@php
    $left = ['home' => 'Home', 'about' => 'About', 'philosophy' => 'Philosophy'];
    $right = ['products' => 'Product', 'ritual' => 'Ritual', 'contact' => 'Contact'];
    $accountUrl = auth()->check()
        ? (in_array(auth()->user()->role, ['admin', 'super_admin']) ? route('admin.dashboard') : route('account'))
        : route('login');
@endphp
<header class="header">
    <div class="bar">
        <div class="side side-left">
            <button class="icon burger" id="burger" type="button" aria-label="Menu" aria-expanded="false">
                <svg viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            </button>
            <nav class="links" aria-label="Main">
                @foreach($left as $route => $label)
                    <a href="{{ route($route) }}" @class(['on' => request()->routeIs($route)])>{{ $label }}</a>
                @endforeach
            </nav>
        </div>

        <a class="brand" href="{{ route('home') }}"><img src="{{ asset('img/logo.webp') }}" alt="">AUSHVERA</a>

        <div class="side side-right">
            <nav class="links" aria-label="More">
                @foreach($right as $route => $label)
                    <a href="{{ route($route) }}" @class(['on' => request()->routeIs($route, $route === 'products' ? 'product' : $route)])>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="tools">
                <a class="icon" href="{{ route('cart') }}" aria-label="Cart">
                    <svg viewBox="0 0 24 24"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 12.4a1.6 1.6 0 0 0 1.6 1.3h8.9a1.6 1.6 0 0 0 1.6-1.2L21.5 8H6"/></svg>
                    <span class="badge" id="cartCount" hidden>0</span>
                </a>
                <a class="icon" href="{{ $accountUrl }}" aria-label="{{ auth()->check() ? 'My account' : 'Sign in' }}">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="7.5" r="4"/><path d="M5 21v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2"/></svg>
                </a>
            </div>
        </div>
    </div>
    <nav class="drawer" id="nav" aria-label="Menu">
        @foreach($left + $right as $route => $label)
            <a href="{{ route($route) }}" @class(['on' => request()->routeIs($route)])>{{ $label }}</a>
        @endforeach
    </nav>
</header>
