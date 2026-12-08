@extends('layouts.app')

@section('title', 'Order #'.$order->id.' – AgriMarket')

@section('content')
    <div class="page">
        <a href="{{ route('orders.index') }}" class="back-link"><x-icon name="arrow-left" :size="16" /> Back to my orders</a>

        <header class="page__head">
            <div>
                <h1 class="page__title">Order #{{ $order->id }}</h1>
                <p class="page__subtitle">Placed <x-date :value="$order->created_at" :time="true" /></p>
            </div>
            <x-status-badge :status="$order->status" class="status-badge--lg" />
        </header>

        @error('cancel')<div class="errors" role="alert">{{ $message }}</div>@enderror

        <section class="panel">
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Product</th><th class="num">Unit price</th><th class="num">Qty</th><th class="num">Subtotal</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>
                                    <div class="item-cell">
                                        <img src="{{ $item->listing?->imageUrl() ?? asset(\App\Models\Listing::PLACEHOLDER_IMAGE) }}" alt="" loading="lazy">
                                        <div>
                                            <span>{{ $item->name }}</span>
                                            @if ($item->listing?->seller_id && $item->listing->seller_id !== auth()->id())
                                                <div><a href="{{ route('messages.show', ['user' => $item->listing->seller_id, 'listing' => $item->listing_id]) }}" class="link">Message seller</a></div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="num" data-label="Unit price"><x-price :amount="$item->unit_price" /></td>
                                <td class="num" data-label="Qty">{{ $item->quantity }}</td>
                                <td class="num" data-label="Subtotal"><x-price :amount="(float) $item->unit_price * $item->quantity" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="summary">
                @if ($order->shipping_name)
                    <div class="summary__row"><span>Shipping fee</span><x-price :amount="$order->shipping_fee" /></div>
                @endif
                <div class="summary__row summary__row--total"><span>Total</span><x-price :amount="$order->total" /></div>
            </div>
        </section>

        @if ($order->shipping_name)
            <section class="panel">
                <h2 class="panel__title">Delivery</h2>
                <dl class="detail-list">
                    <div><dt>Deliver to</dt><dd>{{ $order->shipping_name }}</dd></div>
                    <div><dt>Address</dt><dd>{{ $order->shipping_address }}</dd></div>
                    <div><dt>Phone</dt><dd>{{ $order->shipping_phone }}</dd></div>
                    <div><dt>Payment method</dt><dd>{{ \App\Models\Order::PAYMENT_METHODS[$order->payment_method] ?? '—' }}</dd></div>
                </dl>
            </section>
        @endif

        @if ($order->status === 'pending')
            <form method="post" action="{{ route('orders.cancel', $order) }}"
                  data-confirm="Order #{{ $order->id }} will be cancelled. This can't be undone."
                  data-confirm-title="Cancel this order?" data-confirm-button="Cancel order">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn--danger">Cancel order</button>
            </form>
        @endif
    </div>
@endsection
