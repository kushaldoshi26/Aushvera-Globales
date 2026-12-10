<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Services\OrderService;
use App\Services\Razorpay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    public function __construct(private OrderService $orders)
    {
    }

    public static function onlinePaymentEnabled(): bool
    {
        return Razorpay::enabled();
    }

    public function quote(Request $request)
    {
        $data = $request->validate(['items' => 'present|array|max:50', 'coupon' => 'nullable|string|max:50']);

        return response()->json($this->orders->quote($data['items'], $data['coupon'] ?? null));
    }

    public function show(Request $request)
    {
        return view('frontend.checkout', [
            'user' => $request->user(),
            'online' => self::onlinePaymentEnabled(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'cart' => 'required|json',
            'coupon' => 'nullable|string|max:50',
            'payment_method' => 'required|in:cod' . (self::onlinePaymentEnabled() ? ',razorpay' : ''),
            'ship_name' => 'required|string|max:100',
            'ship_phone' => ['required', 'regex:/^(\+91[\s-]?)?[6-9]\d{9}$/'],
            'ship_address' => 'required|string|max:500',
            'ship_city' => 'required|string|max:100',
            'ship_state' => 'required|string|max:100',
            'ship_pincode' => 'required|digits:6',
        ], ['ship_phone.regex' => 'Enter a valid 10-digit mobile number.']);

        $shipping = collect($data)->only(['ship_name', 'ship_phone', 'ship_address', 'ship_city', 'ship_state', 'ship_pincode'])->all();
        $items = array_filter((array) json_decode($data['cart'], true), 'is_array');

        try {
            $order = $this->orders->place($request->user(), $items, $shipping, $data['payment_method'], $data['coupon'] ?? null);
        } catch (\Exception $e) {
            Log::warning('Checkout failed: ' . $e->getMessage());
            $message = $e instanceof \Illuminate\Database\QueryException ? 'Something went wrong. Please try again.' : $e->getMessage();

            return back()->withInput()->withErrors(['cart' => $message]);
        }

        // Remember the address for next time.
        $request->user()->update([
            'phone' => $shipping['ship_phone'], 'address' => $shipping['ship_address'], 'city' => $shipping['ship_city'],
            'state' => $shipping['ship_state'], 'pincode' => $shipping['ship_pincode'],
        ]);

        return redirect()->route('orders.show', $order)->with('placed', true);
    }

    private function own(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }

    public function order(Request $request, Order $order)
    {
        $this->own($request, $order);

        $razorpayOrderId = null;
        $needsPayment = $order->payment_method === 'razorpay' && $order->payment_status !== 'paid'
            && $order->status !== 'cancelled' && self::onlinePaymentEnabled();

        if ($needsPayment) {
            $razorpayOrderId = $order->razorpay_order_id ?: app(Razorpay::class)->createOrder($order);
        }

        return view('frontend.order', [
            'order' => $order->load('items.product'),
            'needsPayment' => $needsPayment,
            'razorpayOrderId' => $razorpayOrderId,
        ]);
    }

    public function verify(Request $request, Order $order, Razorpay $razorpay)
    {
        $this->own($request, $order);
        $data = $request->validate(['razorpay_payment_id' => 'required|string|max:100', 'razorpay_signature' => 'required|string|max:200']);

        // The signature must match the Razorpay order created for THIS order.
        $expected = hash_hmac('sha256', $order->razorpay_order_id . '|' . $data['razorpay_payment_id'], (string) config('services.razorpay.secret'));

        if (!$order->razorpay_order_id || !self::onlinePaymentEnabled() || !hash_equals($expected, $data['razorpay_signature'])) {
            return back()->withErrors(['payment' => 'Payment could not be verified. If money was deducted, contact us.']);
        }

        // Then ask Razorpay for the amount, currency and status.
        $payment = $razorpay->payment($data['razorpay_payment_id']);
        if (!$payment || ($payment['status'] ?? '') === 'authorized') {
            return redirect()->route('orders.show', $order)->with('status', 'We are confirming your payment. Please do not pay again; this page will update shortly.');
        }
        if (!$razorpay->settle($order, $payment)) {
            return back()->withErrors(['payment' => 'Payment could not be verified. If money was deducted, contact us.']);
        }

        return redirect()->route('orders.show', $order)->with('status', 'Payment received. Thank you!');
    }

    public function cancel(Request $request, Order $order)
    {
        $this->own($request, $order);
        if (!$order->canBeCancelled()) {
            return back()->withErrors(['payment' => 'This order can no longer be cancelled online. Please contact us.']);
        }
        $this->orders->cancelOrder($order);

        return back()->with('status', 'Order cancelled.');
    }

    public function review(Request $request, Product $product)
    {
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:120',
            'review_text' => 'required|string|max:2000',
        ]);

        Review::updateOrCreate(['user_id' => $request->user()->id, 'product_id' => $product->id], $data + [
            'title' => $data['title'] ?? null,
            'is_approved' => false,
            'is_verified_purchase' => $request->user()->orders()->where('payment_status', 'paid')
                ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))->exists(),
        ]);

        return back()->with('status', 'Thank you! Your review will appear once approved.');
    }
}
