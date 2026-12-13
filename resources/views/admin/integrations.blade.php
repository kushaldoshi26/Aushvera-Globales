@extends('layouts.admin')
@section('title', 'Integrations & Plugins')

@section('content')
<div class="page-bar">
    <div class="page-bar-title">Integrations &amp; Plugins</div>
    <span class="badge badge-active" style="font-size:12px;padding:6px 12px;">
        {{ $connectedCount }} / {{ count($cards) }} Connected
    </span>
</div>

<p class="text-muted text-sm" style="margin-bottom:16px;">
    Connect official services using <strong>OAuth / API tokens</strong> (set inside Render Environment or local <code>.env</code>). For your security, raw social media passwords are never asked for or stored.
</p>

@foreach(collect($cards)->groupBy('category') as $category => $items)
<h3 style="margin:22px 0 12px;font-size:1rem;letter-spacing:.04em;text-transform:uppercase;color:var(--admin-muted,#6b7280);">{{ $category }}</h3>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(310px,1fr));gap:16px;">
    @foreach($items as $card)
    <div class="card" style="padding:20px;display:flex;flex-direction:column;gap:10px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
            <strong style="font-size:1.02rem;line-height:1.3;">{{ $card['name'] }}</strong>
            <span class="badge {{ $card['connected'] ? 'badge-active' : 'badge-pending' }}" style="white-space:nowrap;">{{ $card['badge'] }}</span>
        </div>
        <p class="text-muted text-sm" style="margin:0;line-height:1.55;">{{ $card['desc'] }}</p>
        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:2px;">
            @foreach($card['env'] as $key)
                <code style="font-size:11px;padding:2px 7px;border-radius:5px;background:#f3f4f6;color:#374151;">{{ $key }}</code>
            @endforeach
        </div>
        <div class="text-muted text-sm" style="margin-top:auto;padding-top:8px;border-top:1px solid #f0ece3;font-size:12px;">
            {{ $card['note'] }}
        </div>
        <div style="margin-top:6px;">
            <a href="{{ $card['action_url'] }}" @if($card['external']) target="_blank" rel="noopener" @endif class="btn {{ $card['connected'] ? 'btn-outline' : 'btn-primary' }} btn-sm">
                {{ $card['action_label'] }}@if($card['external']) ↗@endif
            </a>
        </div>
    </div>
    @endforeach
</div>
@endforeach
@endsection
