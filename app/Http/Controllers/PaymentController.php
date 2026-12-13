<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Razorpay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    /**
     * Razorpay webhook handler
     */
    public function webhook(Request $request)
    {
        try {
            $webhookSecret = config('services.razorpay.webhook_secret');
            $webhookSignature = $request->header('X-Razorpay-Signature');
            $webhookBody = $request->getContent();

            if (!$webhookSecret || !$webhookSignature) {
                return response()->json(['error' => 'Webhook not configured'], 400);
            }

            // Verify webhook signature
            $expectedSignature = hash_hmac('sha256', $webhookBody, $webhookSecret);

            if (!hash_equals($expectedSignature, $webhookSignature)) {
                Log::error('Webhook signature verification failed');
                return response()->json(['error' => 'Invalid signature'], 400);
            }

            $payload = json_decode($webhookBody, true);
            $event = $payload['event'] ?? '';

            // Handle different webhook events
            switch ($event) {
                case 'payment.captured':
                    $this->handlePaymentCaptured($payload['payload']['payment']['entity']);
                    break;

                case 'payment.failed':
                    $this->handlePaymentFailed($payload['payload']['payment']['entity']);
                    break;

                default:
                    Log::info('Unhandled webhook event', ['event' => $event]);
            }

            return response()->json(['status' => 'success'], 200);

        } catch (\Exception $e) {
            Log::error('Webhook processing error', [
                'error' => $e->getMessage()
            ]);
            return response()->json(['error' => 'Webhook processing failed'], 500);
        }
    }

    private function orderFor(array $payment): ?Order
    {
        // Matched on the Razorpay order id we stored, not on editable "notes".
        return empty($payment['order_id']) ? null : Order::where('razorpay_order_id', $payment['order_id'])->first();
    }

    private function handlePaymentCaptured(array $payment): void
    {
        if ($order = $this->orderFor($payment)) {
            app(Razorpay::class)->settle($order, $payment);
        }
    }

    private function handlePaymentFailed(array $payment): void
    {
        // The customer can retry, so the order stays open. A late "failed" never undoes "paid".
        if ($order = $this->orderFor($payment)) {
            Order::whereKey($order->id)->where('payment_status', 'pending')->update(['payment_status' => 'failed']);
        }
    }
}
