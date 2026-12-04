@extends('layouts.app')

@section('title', 'Messages – AgriMarket')

@section('content')
    <div class="page">
        <header class="page__head">
            <h1 class="page__title">Messages</h1>
        </header>

        <x-empty-state icon="chat" title="Messaging is coming soon"
            text="Chatting directly with buyers and sellers isn't available yet. In the meantime, browse listings and place orders as usual."
            action="Browse Products" :href="route('products')">
            <span class="empty-state__tag">Coming soon</span>
        </x-empty-state>
    </div>
@endsection
