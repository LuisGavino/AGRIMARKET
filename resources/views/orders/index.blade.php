@extends('layouts.app')

@section('title', 'My Orders – AgriMarket')

@section('content')
    <div class="page">
        <header class="page__head">
            <div>
                <h1 class="page__title">My Orders</h1>
                <p class="page__subtitle">Track the status of everything you've ordered.</p>
            </div>
            <a href="{{ route('transactions.index') }}" class="btn btn--secondary btn--sm"><x-icon name="receipt" :size="16" /> My Transactions</a>
        </header>

        @error('cancel')<div class="errors" role="alert">{{ $message }}</div>@enderror

        @if ($orders->isEmpty())
            <x-empty-state icon="bag" title="You have no orders yet"
                text="When you check out items from your Wishlist / Cart, your orders will appear here."
                action="Start Shopping" :href="route('products')" />
        @else
            <div class="order-list">
                @foreach ($orders as $order)
                    @php
                        $first = $order->items->first();
                        $others = $order->items_count - 1;
                    @endphp
                    <article class="order-card">
                        <img class="order-card__img" src="{{ $first?->listing?->imageUrl() ?? asset(\App\Models\Listing::PLACEHOLDER_IMAGE) }}" alt="" loading="lazy">

                        <div class="order-card__main">
                            <div class="order-card__top">
                                <a href="{{ route('orders.show', $order) }}" class="order-card__id">Order #{{ $order->id }}</a>
                                <x-status-badge :status="$order->status" />
                            </div>
                            <div class="order-card__name">
                                {{ $first?->name ?? 'Order items' }}
                                @if ($others > 0)<span class="muted">+ {{ $others }} more {{ \Illuminate\Support\Str::plural('item', $others) }}</span>@endif
                            </div>
                            <dl class="order-card__meta">
                                <div><dt>Quantity</dt><dd>{{ (int) $order->items_quantity }}</dd></div>
                                <div><dt>Total</dt><dd><x-price :amount="$order->total" /></dd></div>
                                <div><dt>Ordered</dt><dd><x-date :value="$order->created_at" /></dd></div>
                            </dl>
                        </div>

                        <div class="order-card__actions">
                            <a href="{{ route('orders.show', $order) }}" class="btn btn--secondary btn--sm">View details</a>
                            @if ($order->status === 'pending')
                                <form method="post" action="{{ route('orders.cancel', $order) }}"
                                      data-confirm="Order #{{ $order->id }} will be cancelled. This can't be undone."
                                      data-confirm-title="Cancel this order?" data-confirm-button="Cancel order">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="btn btn--danger btn--sm">Cancel</button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <x-pagination :paginator="$orders" />
        @endif
    </div>
@endsection
