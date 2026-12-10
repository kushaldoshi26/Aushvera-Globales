@extends('layouts.app')
@section('title', 'Security — AUSHVERA')

@section('content')
<div class="account">
    @include('partials.account-nav')
    <div class="account-main">
        <h1>Security &amp; devices</h1>
        <p class="sub">Your sign-in protection and active devices</p>
        @include('partials.errors')

        <div class="panel">
            <h3>Signed-in devices</h3>
            <div class="scroll"><table class="table">
                <thead><tr><th>Device</th><th>IP address</th><th>Last active</th><th></th></tr></thead>
                <tbody>
                @foreach($devices as $device)
                    <tr>
                        <td>{{ $device->device }}</td>
                        <td>{{ $device->ip_address }}</td>
                        <td>{{ $device->last_activity_at->diffForHumans() }}</td>
                        <td>
                            @if($device->id === $current?->id)
                                <span class="pill">This device</span>
                            @else
                                <form method="post" action="{{ route('sessions.revoke', $device->id) }}">@csrf @method('DELETE')<button class="link" type="submit">Sign out</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            @if($devices->count() > 1)
                <form method="post" action="{{ route('sessions.others') }}">@csrf @method('DELETE')<button class="btn btn-line" type="submit">Sign out all other devices</button></form>
            @endif
        </div>

        <div class="two" style="margin-top:28px;align-items:start">
            <div class="panel">
                <h3>Two-step verification</h3>
                @if($user->two_factor_enabled)
                    <p>On. A code from your authenticator app is asked at every sign-in.</p>
                    <form method="post" action="{{ route('security.recovery') }}">@csrf<button class="btn btn-line" type="submit">New recovery codes</button></form>
                    @unless($user->isStaff() && config('security.admin.mfa_required'))
                        <form method="post" action="{{ route('security.mfa.disable') }}" style="margin-top:10px">@csrf @method('DELETE')<button class="link" type="submit">Turn off</button></form>
                    @endunless
                @else
                    <p>Off. Turn it on so a stolen password is not enough to get in.</p>
                    <a class="btn" href="{{ route('mfa.setup') }}">Turn on</a>
                @endif
            </div>
            <div class="panel">
                <h3>Connected sign-in</h3>
                @foreach(['google' => 'Google', 'facebook' => 'Facebook'] as $provider => $label)
                    @if(in_array($provider, $linked))
                        <p>{{ $label }} <span class="pill">Connected</span></p>
                    @else
                        <form method="post" action="{{ route('security.connect', $provider) }}" style="margin-bottom:10px">@csrf<button class="btn btn-line btn-block" type="submit">Connect {{ $label }}</button></form>
                    @endif
                @endforeach
            </div>
        </div>

        <div class="panel" style="margin-top:28px">
            <h3>Recent sign-ins</h3>
            <div class="scroll"><table class="table">
                <thead><tr><th>When</th><th>Method</th><th>IP address</th></tr></thead>
                <tbody>
                @forelse($history as $entry)
                    <tr><td>{{ \Illuminate\Support\Carbon::parse($entry->login_time)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td><td>{{ ucfirst($entry->login_method ?? 'email') }}</td><td>{{ $entry->ip_address }}</td></tr>
                @empty
                    <tr><td colspan="3">No sign-ins recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            <p class="small muted">See something you do not recognise? Change your password on the <a href="{{ route('account') }}">account page</a>; every other device is signed out.</p>
        </div>
    </div>
</div>
@endsection
