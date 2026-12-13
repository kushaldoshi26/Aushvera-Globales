<?php

namespace App\Services;

use App\Models\Order;
use App\Support\Security;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Razorpay
{
    public static function enabled(): bool
    {
        return config('services.razorpay.enabled') && config('services.razorpay.key') && config('services.razorpay.secret');
    }

    private function api()
    {
        return Http::withBasicAuth(config('services.razorpay.key'), config('services.razorpay.secret'))
            ->baseUrl('https://api.razorpay.com/v1')->timeout(15);
    }

    public static function paise(Order $order): int
    {
        return (int) round($order->total_amount * 100);
    }

    public function createOrder(Order $order): ?string
    {
        try {
            $response = $this->api()->post('/orders', [
                'amount' => self::paise($order),
                'currency' => 'INR',
                'receipt' => 'order_' . $order->id,
                'notes' => ['order_id' => $order->id],
            ]);
            if ($response->successful()) {
                $order->update(['razorpay_order_id' => $response->json('id')]);

                return $response->json('id');
            }
            Log::error('Razorpay order failed with status ' . $response->status());
        } catch (\Exception $e) {
            Log::error('Razorpay order failed: ' . $e->getMessage());
        }

        return null;
    }

    /** The payment as Razorpay itself reports it, or null if it cannot be reached. */
    public function payment(string $id): ?array
    {
        if (!preg_match('/^pay_[A-Za-z0-9]+$/', $id)) {
            return null;
        }
        try {
            $response = $this->api()->get("/payments/$id");

            return $response->successful() ? $response->json() : null;
        } catch (\Exception $e) {
            Log::error('Razorpay lookup failed: ' . $e->getMessage());

            return null;
        }
    }

    /**
     * Mark an order paid, only if the captured payment belongs to it and the money matches.
     * Safe to call any number of times (browser callback and webhooks may both arrive).
     */
    public function settle(Order $order, array $payment): bool
    {
        return DB::transaction(function () use ($order, $payment) {
            $order = Order::whereKey($order->id)->lockForUpdate()->first();

            $matches = $order->razorpay_order_id
                && ($payment['order_id'] ?? null) === $order->razorpay_order_id
                && (int) ($payment['amount'] ?? -1) === self::paise($order)
                && ($payment['currency'] ?? null) === 'INR'
                && ($payment['status'] ?? null) === 'captured';

            if (!$matches) {
                Security::record('payment_mismatch', "Payment did not match order #{$order->id}", $order->user, ['payment' => $payment['id'] ?? null]);

                return false;
            }
            if ($order->payment_status === 'paid') {
                if ($order->transaction_id !== $payment['id']) {
                    Security::record('payment_needs_refund', "Second payment received for order #{$order->id}", $order->user, ['payment' => $payment['id']]);
                }

                return true;
            }

            $changes = ['payment_status' => 'paid', 'transaction_id' => $payment['id']];
            if ($order->status === 'pending') {
                $changes['status'] = 'processing';
            }
            if ($order->status === 'cancelled') {
                Security::record('payment_needs_refund', "Money received for cancelled order #{$order->id}", $order->user, ['payment' => $payment['id']]);
            }
            $order->update($changes);

            return true;
        });
    }
}
