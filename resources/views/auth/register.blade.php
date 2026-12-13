@extends('layouts.auth')
@section('title', 'Create account — AUSHVERA')
@section('heading', 'Create Account')
@section('sub', 'Join the Aushvera ritual')
@section('content')
<form method="post" action="{{ route('register') }}">
    @csrf
    <input id="name" name="name" value="{{ old('name') }}" placeholder="Full Name" aria-label="Full name" autocomplete="name" required>
    <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="Email Address" aria-label="Email address" autocomplete="email" required>
    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="Mobile Number (optional)" aria-label="Mobile number" autocomplete="tel">
    <input id="password" type="password" name="password" placeholder="Password (12+ characters)" aria-label="Password" autocomplete="new-password" minlength="12" required data-strength>
    <p class="auth-strength" aria-live="polite"></p>
    <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Confirm Password" aria-label="Confirm password" autocomplete="new-password" required>
    <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
    <button class="auth-btn" type="submit">Sign Up</button>
</form>
@include('partials.social-login')
<p class="auth-foot">Already have an account? <a class="strong" href="{{ route('login') }}">Sign In</a></p>
@endsection
