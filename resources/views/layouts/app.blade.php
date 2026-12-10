<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.meta')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;500&family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,300;1,400;1,500&family=Playfair+Display:ital,wght@0,600;1,400;1,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/store.css') }}?v={{ filemtime(public_path('css/store.css')) }}">
    @stack('styles')
</head>
<body>
    @include('partials.nav')
    <main>
        @if(session('status') || session('error') || session('success'))
            <div class="narrow">
                <div class="alert {{ session('error') ? 'bad' : '' }}">{{ session('error') ?? session('status') ?? session('success') }}</div>
            </div>
        @endif
        @yield('content')
    </main>
    @include('partials.footer')
    <div class="toast" id="toast" role="status">Added to cart <a href="{{ route('cart') }}">View cart</a></div>
    <script src="{{ asset('js/store.js') }}?v={{ filemtime(public_path('js/store.js')) }}"></script>
    @unless(request()->routeIs('checkout*', 'login', 'register')) @include('partials.assistant') @endunless
    @stack('scripts')
    @auth @include('partials.session-warning') @endauth
</body>
</html>
