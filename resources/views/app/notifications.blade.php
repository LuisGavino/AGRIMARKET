@extends('layouts.app')

@section('title', 'Notifications – AgriMarket')

@section('content')
    <div class="page">
        <header class="page__head">
            <h1 class="page__title">Notifications</h1>
        </header>

        <x-empty-state icon="bell" title="Notifications are coming soon"
            text="You'll be notified here when your orders are confirmed, shipped or delivered. Until then, you can follow every order from My Orders."
            action="View My Orders" :href="route('orders.index')">
            <span class="empty-state__tag">Coming soon</span>
        </x-empty-state>
    </div>
@endsection
