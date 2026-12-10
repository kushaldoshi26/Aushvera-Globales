@extends('layouts.auth')
@section('title', 'Confirm password — AUSHVERA')
@section('heading', 'Confirm It Is You')
@section('sub', 'Enter your password to continue')
@section('content')
<form method="post" action="{{ route('password.confirm') }}">
    @csrf
    <input type="password" name="password" placeholder="Password" aria-label="Password" autocomplete="current-password" required autofocus>
    <button class="auth-btn" type="submit">Continue</button>
</form>
<p class="auth-foot">Signed up with Google or Facebook and have no password? Sign out and use “Forgot Password” to set one.</p>
@endsection
