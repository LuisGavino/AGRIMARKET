@php
    $links = [
        // Customer navigation only: admin pages have their own sidebar and are protected by the admin middleware.
        ['route' => 'home',              'match' => ['home'],                 'icon' => 'home',     'label' => 'Home'],
        ['route' => 'wishlist',          'match' => ['wishlist', 'checkout'], 'icon' => 'cart',     'label' => 'Wishlist / Cart'],
        ['route' => 'orders.index',      'match' => ['orders.*'],             'icon' => 'bag',      'label' => 'My Orders'],
        ['route' => 'transactions.index','match' => ['transactions.*'],       'icon' => 'receipt',  'label' => 'My Transactions'],
        ['route' => 'seller.listings',   'match' => ['seller.*'],             'icon' => 'tag',      'label' => 'Selling'],
        ['route' => 'notifications',     'match' => ['notifications'],        'icon' => 'bell',     'label' => 'Notifications', 'count' => auth()->user()?->unreadNotifications()->count()],
        ['route' => 'messages',          'match' => ['messages', 'messages.*'],'icon' => 'chat',     'label' => 'Messages',      'count' => auth()->user()?->unreadMessagesCount()],
        ['route' => 'settings.account',  'match' => ['settings.*'],           'icon' => 'settings', 'label' => 'Settings'],
    ];
@endphp

<aside class="sidebar">
    @include('partials.brand')

    <button type="button" class="sidebar__search" data-search-open>
        <x-icon name="search" :size="28" />
        <span>Search AgriMarket</span>
    </button>

    <nav class="sidebar__nav" aria-label="Main">
        @foreach ($links as $link)
            @php $active = request()->routeIs(...$link['match']); @endphp
            <a href="{{ route($link['route']) }}" @class(['is-active' => $active]) @if ($active) aria-current="page" @endif>
                <x-icon :name="$link['icon']" :size="26" />
                <span>{{ $link['label'] }}</span>
                @if (! empty($link['count']))<span class="count-badge">{{ $link['count'] > 99 ? '99+' : $link['count'] }}<span class="sr-only"> unread</span></span>@endif
            </a>
        @endforeach
    </nav>

    <div class="sidebar__footer">
        <div class="sidebar__user">
            <div class="sidebar__avatar">
                <img src="{{ auth()->user()?->avatarUrl() ?? asset('images/avatar-user.jpg') }}" alt="">
            </div>
            <div>
                <div class="sidebar__name">{{ auth()->user()?->name }}</div>
                <div class="sidebar__role">{{ auth()->user()?->isAdmin() ? 'Admin' : 'User' }}</div>
            </div>
        </div>

        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="sidebar__logout">
                <x-icon name="logout" :size="30" /> Log Out
            </button>
        </form>
    </div>
</aside>
