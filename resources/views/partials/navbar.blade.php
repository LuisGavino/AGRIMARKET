<header class="navbar">
    <div class="navbar__inner">
        @include('partials.brand')

        <nav class="navbar__menu" aria-label="Primary">
            <a href="{{ route('landing') }}" @class(['is-active' => request()->routeIs('landing')])>Home</a>
            <a href="{{ route('about') }}" @class(['is-active' => request()->routeIs('about')])>About</a>
            <a href="{{ route('products') }}" @class(['is-active' => request()->routeIs('products', 'products.show')])>Products</a>
        </nav>

        <div class="navbar__actions">
            @auth
                <a href="{{ route('wishlist') }}" class="btn btn--accent">Wishlist / Cart</a>
                <a href="{{ route(auth()->user()->homeRoute()) }}" class="btn btn--accent">My Account</a>
            @else
                <a href="{{ route('login') }}" class="btn btn--accent">Login</a>
                <a href="{{ route('signup') }}" class="btn btn--accent">Sign Up</a>
            @endauth
        </div>
    </div>
</header>
