@extends('layouts.auth')
@section('title', 'Verification code — AUSHVERA')
@section('heading', 'Enter Your Code')
@section('sub', 'Open your authenticator app')
@section('content')
<form method="post" action="{{ route('mfa.verify') }}">
    @csrf
    <input name="code" autocomplete="one-time-code" maxlength="11" placeholder="6-digit code or recovery code" aria-label="Verification code" required autofocus>
    <button class="auth-btn" type="submit">Verify</button>
</form>
<form method="post" action="{{ route('logout') }}">@csrf<button class="auth-link" type="submit">Sign in as someone else</button></form>
@endsection
