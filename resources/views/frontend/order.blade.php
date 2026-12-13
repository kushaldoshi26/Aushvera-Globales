@extends('layouts.app')
@section('title', 'Order #' . $order->id . ' — AUSHVERA')

@section('content')
<section class="section" @if(session('placed')) data-order-placed @endif>
    <div class="narrow">
        <div class="center">
            <p class="eyebrow">{{ session('placed') ? 'Thank you' : 'Your order' }}</p>
            <h1>Order #{{ $order->id }}</h1>
            <div class="rule"></div>
            <p><span class="pill">{{ $order->status }}</span> <span class="pill">Payment: {{ $order->payment_status }}</span></p>
        </div>
        @include('partials.errors')

        <div class="panel" style="margin-top:24px">
            @foreach($order->items as $item)
                <div class="sum"><span>{{ $item->product->name ?? 'Product' }} × {{ $item->quantity }}</span><span>₹{{ number_format($item->price * $item->quantity, 2) }}</span></div>
            @endforeach
            @if($order->discount_amount > 0)<div class="sum"><span>Discount ({{ $order->coupon_code }})</span><span>−₹{{ number_format($order->discount_amount, 2) }}</span></div>@endif
            <div class="sum total"><span>Total</span><span>₹{{ number_format($order->total_amount, 2) }}</span></div>
        </div>

        @if($order->ship_address)
            <div class="panel" style="margin-top:20px">
                <h3>Delivering to</h3>
                <p>{{ $order->ship_name }} · {{ $order->ship_phone }}<br>{{ $order->ship_address }}<br>{{ $order->ship_city }}, {{ $order->ship_state }} {{ $order->ship_pincode }}</p>
                <p class="small muted">{{ $order->payment_method === 'cod' ? 'Cash on delivery' : 'Online payment' }}</p>
            </div>
        @endif

        <div class="buy" style="justify-content:center">
            @if($needsPayment && $razorpayOrderId)
                <button class="btn btn-gold" id="payNow" type="button">Pay ₹{{ number_format($order->total_amount, 2) }}</button>
                <form method="post" action="{{ route('orders.verify', $order) }}" id="verifyForm">
                    @csrf
                    <input type="hidden" name="razorpay_payment_id" id="rzpPayment">
                    <input type="hidden" name="razorpay_signature" id="rzpSignature">
                </form>
            @elseif($needsPayment)
                <p class="alert bad">Online payment is unavailable right now. Please try again in a little while.</p>
            @endif
            @if($order->canBeCancelled())
                <form method="post" action="{{ route('orders.cancel', $order) }}" data-confirm="Cancel this order?">@csrf<button class="btn btn-line" type="submit">Cancel order</button></form>
            @endif
            <a class="btn" href="{{ route('account') }}">My orders</a>
        </div>
    </div>
</section>
@endsection

@if($needsPayment && $razorpayOrderId)
@push('scripts')
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('payNow').addEventListener('click', function () {
    new Razorpay({
        key: @json(config('services.razorpay.key')),
        order_id: @json($razorpayOrderId),
        name: 'AUSHVERA',
        description: @json('Order #' . $order->id),
        prefill: { name: @json($order->ship_name), contact: @json($order->ship_phone), email: @json(auth()->user()->email) },
        theme: { color: '#111d3c' },
        handler: function (r) {
            document.getElementById('rzpPayment').value = r.razorpay_payment_id;
            document.getElementById('rzpSignature').value = r.razorpay_signature;
            document.getElementById('verifyForm').submit();
        }
    }).open();
});
</script>
@endpush
@endif
