<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockHistory;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Price a cart from the database. The browser only sends ids and quantities.
     *
     * @param  array<int, array{id:int, qty:int}>  $items
     */
    public function quote(array $items, ?string $couponCode = null): array
    {
        $quantities = [];
        foreach ($items as $item) {
            $id = (int) ($item['id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            if ($id > 0 && $qty > 0) {
                $quantities[$id] = min(20, ($quantities[$id] ?? 0) + $qty);
            }
        }

        $products = Product::active()->whereIn('id', array_keys($quantities))->get()->keyBy('id');
        $lines = [];
        $problems = [];

        foreach ($quantities as $id => $qty) {
            $product = $products->get($id);
            if (!$product) {
                continue;
            }
            if (!$product->hasStock($qty)) {
                $problems[] = $product->stock > 0
                    ? "Only {$product->stock} left of {$product->name}."
                    : "{$product->name} is out of stock.";
            }
            $lines[] = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => (float) $product->price,
                'qty' => $qty,
                'total' => round($product->price * $qty, 2),
                'image' => $product->image_url,
                'url' => route('product', ['id' => $product->id]),
            ];
        }

        $subtotal = round(array_sum(array_column($lines, 'total')), 2);
        [$discount, $coupon, $couponError] = $this->discountFor($couponCode, $subtotal);

        return [
            'lines' => $lines,
            'problems' => $problems,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon' => $coupon?->code,
            'coupon_error' => $couponError,
            'total' => round($subtotal - $discount, 2),
        ];
    }

    /** @return array{0: float, 1: ?Coupon, 2: ?string} */
    private function discountFor(?string $code, float $subtotal): array
    {
        $code = trim((string) $code);
        if ($code === '') {
            return [0.0, null, null];
        }

        $coupon = Coupon::whereRaw('UPPER(code) = ?', [strtoupper($code)])->where('is_active', true)->first();
        $error = match (true) {
            !$coupon => 'That coupon code is not valid.',
            $coupon->valid_from && $coupon->valid_from->isFuture() => 'This coupon is not active yet.',
            $coupon->valid_until && $coupon->valid_until->endOfDay()->isPast() => 'This coupon has expired.',
            $coupon->usage_limit && $coupon->used_count >= $coupon->usage_limit => 'This coupon has been fully used.',
            $coupon->min_order_amount && $subtotal < $coupon->min_order_amount => 'Add more items to use this coupon (minimum ₹' . number_format($coupon->min_order_amount, 2) . ').',
            default => null,
        };

        if ($error) {
            return [0.0, null, $error];
        }

        $discount = $coupon->type === 'percentage' ? $subtotal * min(100, max(0, (float) $coupon->value)) / 100 : (float) $coupon->value;

        return [round(min($discount, $subtotal), 2), $coupon, null];
    }

    public function place(User $user, array $items, array $shipping, string $method, ?string $couponCode = null): Order
    {
        return DB::transaction(function () use ($user, $items, $shipping, $method, $couponCode) {
            Product::whereIn('id', array_column($items, 'id'))->lockForUpdate()->get();
            $quote = $this->quote($items, $couponCode);

            if (!$quote['lines']) {
                throw new Exception('Your cart is empty.');
            }
            if ($quote['problems']) {
                throw new Exception(implode(' ', $quote['problems']));
            }
            if ($quote['coupon_error']) {
                throw new Exception($quote['coupon_error']);
            }

            $order = $user->orders()->create($shipping + [
                'total_amount' => $quote['total'],
                'discount_amount' => $quote['discount'],
                'coupon_code' => $quote['coupon'],
                'status' => 'pending',
                'payment_status' => 'pending',
                'payment_method' => $method,
            ]);

            if ($quote['coupon']) {
                Coupon::where('code', $quote['coupon'])->increment('used_count');
            }

            foreach ($quote['lines'] as $line) {
                $order->items()->create(['product_id' => $line['id'], 'quantity' => $line['qty'], 'price' => $line['price']]);

                $product = Product::find($line['id']);
                if ($product->track_inventory) {
                    $before = $product->stock;
                    $product->decrement('stock', $line['qty']);
                    StockHistory::create([
                        'product_id' => $product->id,
                        'quantity_change' => -$line['qty'],
                        'stock_before' => $before,
                        'stock_after' => $product->stock,
                        'type' => 'sale',
                        'reference_type' => 'order',
                        'reference_id' => $order->id,
                        'user_id' => $user->id,
                    ]);
                }
            }

            return $order;
        });
    }

    /**
     * Cancel an order and restore stock
     */
    public function cancelOrder(Order $order): void
    {
        if (in_array($order->status, ['shipped', 'delivered', 'cancelled'])) {
            throw new Exception("Cannot cancel order with status: {$order->status}");
        }

        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $product = Product::lockForUpdate()->find($item->product_id);
                if ($product?->track_inventory) {
                    $stockBefore = $product->stock;
                    $product->increment('stock', $item->quantity);

                    StockHistory::create([
                        'product_id' => $product->id,
                        'quantity_change' => $item->quantity,
                        'stock_before' => $stockBefore,
                        'stock_after' => $product->stock,
                        'type' => 'return',
                        'reference_type' => 'order',
                        'reference_id' => $order->id,
                        'user_id' => $order->user_id,
                        'notes' => 'Order cancelled'
                    ]);
                }
            }

            $order->update(['status' => 'cancelled']);
        });
    }

    /**
     * Transition order status
     */
    public function updateStatus(Order $order, string $status, ?string $paymentStatus = null): void
    {
        $data = ['status' => $status];
        if ($paymentStatus) {
            $data['payment_status'] = $paymentStatus;
        }
        $order->update($data);
    }
}
