@extends('layouts.auth')
@section('title', 'Team sign in — AUSHVERA')
@section('heading', 'Team Sign In')
@section('sub', 'Aushvera admin, manager and staff access')
@section('note', 'Admin accounts use a second step (authenticator app) after the password.')
@section('content')
<form method="post" action="{{ route('login') }}">
    @csrf
    <input type="email" name="email" value="{{ old('email') }}" placeholder="Work email" aria-label="Work email" autocomplete="username" required autofocus>
    <input type="password" name="password" placeholder="Password" aria-label="Password" autocomplete="current-password" required>
    <button class="auth-btn" type="submit">Sign In to Dashboard</button>
</form>
<div class="auth-or"><span>or</span></div>
<div class="auth-social">
    <a href="{{ route('auth.redirect', 'google') }}"><i class="fa-brands fa-google" aria-hidden="true"></i> Continue with Google</a>
</div>
<p class="auth-foot"><a href="{{ route('password.request') }}">Forgot Password?</a></p>
<p class="auth-foot">Shopping instead? <a class="strong" href="{{ route('login') }}">Customer sign in</a></p>
@endsection
