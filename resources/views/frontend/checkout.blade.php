@extends('layouts.app')
@section('title', 'Checkout — AUSHVERA')

@section('content')
<section class="section" data-summary="{{ route('cart.quote') }}">
    <div class="wrap">
        <h1 class="center">Checkout</h1>
        <div class="center"><div class="rule"></div></div>
        @include('partials.errors')
        <div class="alert bad" id="cartStatus" hidden></div>
        <div class="center" id="emptyCart" hidden>
            <p class="muted">Your cart is empty.</p>
            <p><a class="btn" href="{{ route('products') }}">Shop now</a></p>
        </div>
        <div class="cols" id="fullCart" hidden>
            <form class="panel" method="post" action="{{ route('checkout.store') }}">
                @csrf
                <input type="hidden" name="cart" id="cartField">
                <input type="hidden" name="coupon" id="couponField">
                <h3 style="margin-bottom:16px">Delivery address</h3>
                <div class="fields">
                    <div class="field"><label for="ship_name">Full name</label><input id="ship_name" name="ship_name" autocomplete="name" required value="{{ old('ship_name', $user->name) }}"></div>
                    <div class="field"><label for="ship_phone">Mobile number</label><input id="ship_phone" name="ship_phone" type="tel" autocomplete="tel" required value="{{ old('ship_phone', $user->phone) }}"></div>
                </div>
                <div class="field"><label for="ship_address">Address</label><textarea id="ship_address" name="ship_address" rows="3" autocomplete="street-address" required>{{ old('ship_address', $user->address) }}</textarea></div>
                <div class="fields">
                    <div class="field"><label for="ship_city">City</label><input id="ship_city" name="ship_city" required value="{{ old('ship_city', $user->city) }}"></div>
                    <div class="field"><label for="ship_state">State</label><input id="ship_state" name="ship_state" required value="{{ old('ship_state', $user->state) }}"></div>
                    <div class="field"><label for="ship_pincode">PIN code</label><input id="ship_pincode" name="ship_pincode" inputmode="numeric" pattern="\d{6}" maxlength="6" required value="{{ old('ship_pincode', $user->pincode) }}"></div>
                </div>
                <h3 style="margin:10px 0 12px">Payment</h3>
                @if($online)<label class="check"><input type="radio" name="payment_method" value="razorpay" checked> Pay online (UPI, card, net banking)</label>@endif
                <label class="check"><input type="radio" name="payment_method" value="cod" @checked(!$online)> Cash on delivery</label>
                <button class="btn btn-gold btn-block" type="submit" style="margin-top:22px">Place order</button>
            </form>
            <div class="panel">
                <div id="lines" data-editable="0"></div>
                @include('partials.summary')
                <p class="small"><a href="{{ route('cart') }}">Edit cart</a></p>
            </div>
        </div>
    </div>
</section>
@endsection
