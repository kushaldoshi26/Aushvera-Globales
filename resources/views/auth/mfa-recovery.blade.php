@extends('layouts.auth')
@section('title', 'Recovery codes — AUSHVERA')
@section('heading', 'Save Your Recovery Codes')
@section('sub', 'Shown only once. Each code works one time if you lose your phone.')
@section('content')
<ul class="auth-codes">@foreach($codes as $code)<li><code>{{ $code }}</code></li>@endforeach</ul>
<p class="auth-foot"><a class="auth-btn auth-go" href="{{ auth()->user()->isStaff() ? route('admin.dashboard') : route('security') }}">I have saved them</a></p>
@endsection
