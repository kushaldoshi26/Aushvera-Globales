@extends('layouts.auth')
@section('title', 'Two-step verification — AUSHVERA')
@section('heading', 'Protect Your Account')
@section('sub', 'Scan this with Google Authenticator or Microsoft Authenticator')
@section('content')
<div class="auth-qr" id="qr" data-uri="{{ $uri }}"></div>
<p class="auth-foot">Cannot scan? Type this key in the app:<br><code class="auth-key">{{ trim(chunk_split($secret, 4, ' ')) }}</code></p>
<form method="post" action="{{ route('mfa.enable') }}">
    @csrf
    <input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="6-digit code from the app" aria-label="6-digit code" required autofocus>
    <button class="auth-btn" type="submit">Turn On</button>
</form>
<form method="post" action="{{ route('logout') }}">@csrf<button class="auth-link" type="submit">Sign out</button></form>
@endsection
@push('scripts')
<script src="{{ asset('js/qrcode.js') }}"></script>
<script>
(function () {
    const box = document.getElementById('qr'), qr = qrcode(0, 'M');
    qr.addData(box.dataset.uri); qr.make();
    box.innerHTML = qr.createSvgTag({cellSize: 5, margin: 8, scalable: true});
})();
</script>
@endpush
