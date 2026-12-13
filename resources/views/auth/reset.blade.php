@extends('layouts.auth')
@section('title', 'Reset password — AUSHVERA')
@section('heading', 'Reset Password')
@section('sub', 'Enter the code from your email')
@section('content')
<form method="post" action="{{ route('password.update') }}">
    @csrf
    <input type="email" name="email" value="{{ old('email', $email) }}" placeholder="Email Address" aria-label="Email address" required>
    <input name="code" inputmode="numeric" maxlength="6" placeholder="6-digit Code" aria-label="6-digit code" required>
    <input type="password" name="password" placeholder="New Password (12+ characters)" aria-label="New password" autocomplete="new-password" minlength="12" required data-strength>
    <p class="auth-strength" aria-live="polite"></p>
    <input type="password" name="password_confirmation" placeholder="Confirm New Password" aria-label="Confirm new password" required>
    <button class="auth-btn" type="submit">Change Password</button>
</form>
<p class="auth-foot"><a class="strong" href="{{ route('login') }}">Back to Sign In</a></p>
@endsection
