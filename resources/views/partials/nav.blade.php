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
<nav class="app-tabbar" aria-label="Quick navigation">
    <a href="{{ route('home') }}" @class(['is-active' => request()->routeIs('home')])>
        <svg viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1z"/></svg>
        <span>Home</span>
    </a>
    <a href="{{ route('products') }}" @class(['is-active' => request()->routeIs('products', 'product')])>
        <svg viewBox="0 0 24 24"><path d="M6 2h12l2 5H4z"/><path d="M4 7v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7"/><path d="M9.5 11a2.5 2.5 0 0 0 5 0"/></svg>
        <span>Shop</span>
    </a>
    <a href="{{ route('ritual') }}" @class(['is-active' => request()->routeIs('ritual')])>
        <svg viewBox="0 0 24 24"><path d="M12 3c2.8 4 6 6.8 6 10.2a6 6 0 1 1-12 0C6 9.8 9.2 7 12 3z"/></svg>
        <span>Ritual</span>
    </a>
    <a href="{{ route('cart') }}" @class(['is-active' => request()->routeIs('cart', 'checkout*')])>
        <span class="tab-icon">
            <svg viewBox="0 0 24 24"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.6 12.4a1.6 1.6 0 0 0 1.6 1.3h8.9a1.6 1.6 0 0 0 1.6-1.2L21.5 8H6"/></svg>
            <span class="badge" data-cart-badge hidden>0</span>
        </span>
        <span>Cart</span>
    </a>
    <a href="{{ $accountUrl }}" @class(['is-active' => request()->routeIs('account', 'login', 'register', 'security', 'admin.*')])>
        <svg viewBox="0 0 24 24"><circle cx="12" cy="7.5" r="4"/><path d="M5 21v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2"/></svg>
        <span>{{ auth()->check() ? 'Account' : 'Login' }}</span>
    </a>
</nav>
