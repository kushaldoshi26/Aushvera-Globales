<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.meta')
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Playfair+Display:wght@600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/store.css') }}?v={{ filemtime(public_path('css/store.css')) }}">
</head>
<body class="auth-page">
    <main class="auth-card">
        <a class="auth-close" href="{{ route('home') }}" aria-label="Close and go to home">&times;</a>
        <img class="auth-logo" src="{{ asset('img/logo.webp') }}" alt="Aushvera">
        <h1>@yield('heading')</h1>
        <p class="auth-sub">@yield('sub')</p>
        @hasSection('note')<p class="auth-note">@yield('note')</p>@endif

        @if(session('error'))<div class="alert bad">{{ session('error') }}</div>@endif
        @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
        @include('partials.errors')

        @yield('content')
    </main>
    <script src="{{ asset('js/password-strength.js') }}"></script>
    @stack('scripts')
    @auth @include('partials.session-warning') @endauth
</body>
</html>
