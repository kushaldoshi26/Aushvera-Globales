@extends('layouts.app')
@section('title', 'Your Cart — AUSHVERA')

@section('content')
<section class="section" data-summary="{{ route('cart.quote') }}">
    <div class="wrap">
        <h1 class="center title-classic" style="margin-bottom:32px">Shopping Cart</h1>
        <div class="alert bad" id="cartStatus" hidden></div>
        <div class="center" id="emptyCart" hidden>
            <p class="muted">Your cart is empty.</p>
            <p><a class="btn btn-line" href="{{ route('products') }}">Shop now</a></p>
        </div>
        <div class="cols" id="fullCart" hidden>
            <div class="panel" id="lines" data-editable="1"></div>
            <div class="panel">
                @include('partials.summary')
                <a class="btn btn-gold btn-block" id="goCheckout" href="{{ route('checkout') }}">Checkout</a>
                <p class="center small" style="margin-top:12px"><a href="{{ route('products') }}">Continue shopping</a></p>
            </div>
        </div>
    </div>
</section>
@endsection
