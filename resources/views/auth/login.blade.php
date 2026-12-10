@extends('layouts.auth')
@section('title', 'Sign in — AUSHVERA')
@section('heading', 'Welcome Back')
@section('sub', 'Sign in to your Aushvera account')
@section('note', 'Works for both Admin & User accounts')
@section('content')
<form method="post" action="{{ route('login') }}">
    @csrf
    <input type="email" name="email" value="{{ old('email') }}" placeholder="Email Address" aria-label="Email address" autocomplete="email" required>
    <input type="password" name="password" placeholder="Password" aria-label="Password" autocomplete="current-password" required>
    <label class="auth-check"><input type="checkbox" name="remember" value="1"> Remember me for 7 days</label>
    <button class="auth-btn" type="submit">Sign In</button>
</form>
@include('partials.social-login')
<p class="auth-foot"><a href="{{ route('password.request') }}">Forgot Password?</a></p>
<p class="auth-foot">Don't have an account? <a class="strong" href="{{ route('register') }}">Sign Up</a></p>
@endsection
