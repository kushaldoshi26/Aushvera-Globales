@extends('layouts.auth')
@section('title', 'Verify email — AUSHVERA')
@section('heading', 'Verify Your Email')
@section('sub', 'Open the link we emailed to you')
@section('content')
<form method="post" action="{{ route('verification.send') }}">@csrf<button class="auth-btn" type="submit">Send Again</button></form>
<form method="post" action="{{ route('logout') }}">@csrf<button class="auth-link" type="submit">Sign out</button></form>
@endsection
