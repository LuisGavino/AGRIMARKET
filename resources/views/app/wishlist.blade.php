@extends('layouts.app')

@section('title', 'My Wishlist – AgriMarket')

@section('content')
    <div class="wishlist">
        <h1>My Wishlist</h1>
        <p style="text-align:right;margin:8px 24px;font-size:12px"><a href="{{ route('orders.index') }}" class="link">My Orders</a> &middot; <a href="{{ route('transactions.index') }}" class="link">My Transactions</a></p>

        @error('wishlist')<div class="errors" role="alert" style="margin:12px 24px">{{ $message }}</div>@enderror
        @error('quantity')<div class="errors" role="alert" style="margin:12px 24px">{{ $message }}</div>@enderror

        <table>
            <thead>
                <tr>
                    <th>Image</th><th>Product Name</th><th>Price</th><th>Quantity</th><th>Total</th><th>Delete</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($items as $item)
                    <tr>
                        <td><img src="{{ $item->listing->imageUrl() }}" alt="{{ $item->listing->name }}"></td>
                        <td>
                            {{ $item->listing->name }}
                            @if ($item->listing->status !== 'active' || $item->listing->quantity < $item->quantity)
                                <div style="color:var(--red)">{{ $item->listing->status !== 'active' || $item->listing->quantity < 1 ? 'No longer available' : 'Only '.$item->listing->quantity.' left' }}</div>
                            @endif
                        </td>
                        <td>₱ {{ number_format((float) $item->listing->price, 2) }}</td>
                        <td>
                            <span class="qty">
                                <form method="post" action="{{ route('wishlist.update', $item) }}" style="display:contents">
                                    @csrf @method('PATCH')
                                    <button type="submit" name="quantity" value="{{ $item->quantity - 1 }}" aria-label="Decrease" @disabled($item->quantity <= 1)>-</button>
                                    <span>{{ $item->quantity }}</span>
                                    <button type="submit" name="quantity" value="{{ $item->quantity + 1 }}" aria-label="Increase" @disabled($item->quantity >= $item->listing->quantity)>+</button>
                                </form>
                            </span>
                        </td>
                        <td>₱ {{ number_format((float) $item->listing->price * $item->quantity, 2) }}</td>
                        <td>
                            <form method="post" action="{{ route('wishlist.destroy', $item) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="trash" aria-label="Remove {{ $item->listing->name }}"><x-icon name="trash" :size="16" /></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Your wishlist is empty. <a href="{{ route('products') }}" class="link">Browse products</a></td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="wishlist__totals">
            <div class="row"><span>Sub Total</span><span>₱ {{ number_format($subtotal, 2) }}</span></div>
            <div class="row"><span>Shipping</span><span>₱ {{ number_format($shipping, 2) }}</span></div>
            <div class="row"><span>Total</span><span>₱ {{ number_format($subtotal + $shipping, 2) }}</span></div>
            @if ($items->isNotEmpty())
                <a href="{{ route('checkout') }}" class="btn btn--red">Check Out</a>
            @endif
        </div>
    </div>
@endsection
