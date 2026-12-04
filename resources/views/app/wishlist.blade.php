@extends('layouts.app')

@section('title', 'Wishlist / Cart – AgriMarket')

@section('content')
    <div class="page">
        <header class="page__head">
            <div>
                <h1 class="page__title">Wishlist / Cart</h1>
                <p class="page__subtitle">Products you save here are the ones you check out.</p>
            </div>
            <div class="action-row action-row--tight">
                <a href="{{ route('orders.index') }}" class="btn btn--secondary btn--sm"><x-icon name="bag" :size="16" /> My Orders</a>
                <a href="{{ route('transactions.index') }}" class="btn btn--secondary btn--sm"><x-icon name="receipt" :size="16" /> My Transactions</a>
            </div>
        </header>

        @error('wishlist')<div class="errors" role="alert">{{ $message }}</div>@enderror
        @error('quantity')<div class="errors" role="alert">{{ $message }}</div>@enderror

        @if ($items->isEmpty())
            <x-empty-state icon="cart" title="Your Wishlist / Cart is empty"
                text="Save products you like and they'll be waiting here when you're ready to check out."
                action="Start Shopping" :href="route('products')" />
        @else
            <div class="cart">
                <div class="table-wrap panel">
                    <table class="data-table">
                        <thead>
                            <tr><th>Product</th><th class="num">Price</th><th>Quantity</th><th class="num">Total</th><th><span class="sr-only">Remove</span></th></tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                @php
                                    $listing = $item->listing;
                                    $unavailable = $listing->status !== 'active' || $listing->quantity < 1;
                                @endphp
                                <tr>
                                    <td>
                                        <div class="item-cell">
                                            <img src="{{ $listing->imageUrl() }}" alt="">
                                            <div>
                                                @if ($listing->status === 'active')
                                                    <a href="{{ route('products.show', $listing) }}" class="strong-link">{{ $listing->name }}</a>
                                                @else
                                                    <span class="strong-link">{{ $listing->name }}</span>
                                                @endif
                                                @if ($unavailable)
                                                    <div class="text-danger">No longer available</div>
                                                @elseif ($listing->quantity < $item->quantity)
                                                    <div class="text-danger">Only {{ $listing->quantity }} left</div>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="num" data-label="Price"><x-price :amount="$listing->price" /></td>
                                    <td data-label="Quantity">
                                        <form method="post" action="{{ route('wishlist.update', $item) }}" class="qty__control qty__control--sm">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="qty__btn" name="quantity" value="{{ $item->quantity - 1 }}" aria-label="Decrease quantity of {{ $listing->name }}" @disabled($item->quantity <= 1)><x-icon name="minus" :size="14" /></button>
                                            <span class="qty__value">{{ $item->quantity }}</span>
                                            <button type="submit" class="qty__btn" name="quantity" value="{{ $item->quantity + 1 }}" aria-label="Increase quantity of {{ $listing->name }}" @disabled($item->quantity >= $listing->quantity)><x-icon name="plus" :size="14" /></button>
                                        </form>
                                    </td>
                                    <td class="num" data-label="Total"><x-price :amount="(float) $listing->price * $item->quantity" /></td>
                                    <td class="num">
                                        <form method="post" action="{{ route('wishlist.destroy', $item) }}"
                                              data-confirm="{{ $listing->name }} will be removed from your Wishlist / Cart."
                                              data-confirm-title="Remove this item?" data-confirm-button="Remove">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="icon-btn icon-btn--danger" aria-label="Remove {{ $listing->name }}" title="Remove"><x-icon name="trash" :size="18" /></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <aside class="panel cart__summary">
                    <h2 class="panel__title">Order summary</h2>
                    <div class="summary__row"><span>Subtotal</span><x-price :amount="$subtotal" /></div>
                    <div class="summary__row"><span>Shipping</span><x-price :amount="$shipping" /></div>
                    <div class="summary__row summary__row--total"><span>Total</span><x-price :amount="$subtotal + $shipping" /></div>
                    <a href="{{ route('checkout') }}" class="btn btn--primary btn--block btn--lg">Check Out</a>
                    <a href="{{ route('products') }}" class="btn btn--secondary btn--block">Continue Shopping</a>
                </aside>
            </div>
        @endif
    </div>
@endsection
