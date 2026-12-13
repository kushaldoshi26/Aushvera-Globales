@extends('layouts.auth')
@section('title', 'Forgot password — AUSHVERA')
@section('heading', 'Forgot Password')
@section('sub', 'We will email you a 6-digit code')
@section('content')
<form method="post" action="{{ route('password.email') }}">
    @csrf
    <input type="email" name="email" value="{{ old('email') }}" placeholder="Email Address" aria-label="Email address" required>
    <button class="auth-btn" type="submit">Send Code</button>
</form>
<p class="auth-foot"><a class="strong" href="{{ route('login') }}">Back to Sign In</a></p>
@endsection
