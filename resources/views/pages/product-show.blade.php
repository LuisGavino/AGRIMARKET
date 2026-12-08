@extends('layouts.public')

@section('title', $listing->name.' – AgriMarket')
@section('body_class', 'public--gradient')

@php
    $stock = (int) $listing->quantity;
    $lowStock = \App\Models\Listing::LOW_STOCK_THRESHOLD;
    $type = \App\Models\Listing::TYPES[$listing->type];
    $isOwn = $listing->seller_id !== null && $listing->seller_id === auth()->id();
@endphp

@section('content')
    <div class="products-wrap">
        <a href="{{ route('products') }}" class="back-link"><x-icon name="arrow-left" :size="16" /> Back to products</a>

        <article class="product-detail">
            <div class="product-detail__media">
                <img src="{{ $listing->imageUrl() }}" alt="{{ $listing->name }}">
            </div>

            <div class="product-detail__info">
                <p class="product-detail__eyebrow">{{ $listing->category?->name ?? 'Uncategorized' }} &middot; {{ $type['label'] }}</p>
                <h1 class="product-detail__title">{{ $listing->name }}</h1>

                <div class="product-detail__price-row">
                    <x-price :amount="$listing->price" class="product-detail__price" />
                    @if ($stock < 1)
                        <span class="stock-badge stock-badge--out">Out of stock</span>
                    @elseif ($stock <= $lowStock)
                        <span class="stock-badge stock-badge--low">Only {{ $stock }} left</span>
                    @else
                        <span class="stock-badge stock-badge--in">In stock</span>
                    @endif
                </div>

                @if ($listing->description)
                    <p class="product-detail__desc">{{ $listing->description }}</p>
                @endif

                <dl class="detail-list product-detail__specs">
                    <div><dt>Available</dt><dd>{{ $stock }}</dd></div>
                    @foreach ($type['fields'] as $field => $label)
                        @php $value = $field === 'harvest_date' ? ($listing->harvest_date ? \App\Support\Format::date($listing->harvest_date) : null) : $listing->{$field}; @endphp
                        @if ($value !== null && $value !== '')<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endif
                    @endforeach
                    @if ($listing->location)<div><dt>Location</dt><dd>{{ $listing->location }}</dd></div>@endif
                    @if ($listing->seller)<div><dt>Provider</dt><dd>{{ $listing->seller->name }}</dd></div>@endif
                    <div><dt>Listed</dt><dd><x-date :value="$listing->created_at" /></dd></div>
                </dl>

                @if ($errors->any())
                    <div class="errors" role="alert">
                        @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif

                @if ($isOwn)
                    <p class="product-detail__note">This is your listing. <a href="{{ route('seller.listings') }}">Manage it in Selling</a>.</p>
                @elseif ($stock > 0)
                    <form method="post" action="{{ route('wishlist.store', $listing) }}" class="product-detail__buy">
                        @csrf
                        <input type="hidden" name="go" value="1">
                        <div class="qty" data-qty>
                            <label for="qty-input" class="qty__label">Quantity</label>
                            <div class="qty__control">
                                <button type="button" class="qty__btn" data-qty-dec aria-label="Decrease quantity"><x-icon name="minus" :size="16" /></button>
                                <input id="qty-input" type="number" name="quantity" value="{{ min((int) old('quantity', 1), $stock) }}" min="1" max="{{ $stock }}" step="1" inputmode="numeric" required>
                                <button type="button" class="qty__btn" data-qty-inc aria-label="Increase quantity"><x-icon name="plus" :size="16" /></button>
                            </div>
                            <span class="qty__hint">{{ $stock }} available</span>
                        </div>
                        <button type="submit" class="btn btn--primary btn--lg"><x-icon name="heart" :size="18" /> Add to Wishlist / Cart</button>
                    </form>
                    <p class="product-detail__note">Items in your Wishlist / Cart are what you check out.</p>
                @else
                    <button type="button" class="btn btn--secondary btn--lg" disabled>Out of stock</button>
                @endif

                @if (! $isOwn && $listing->seller)
                    <a href="{{ route('messages.show', ['user' => $listing->seller, 'listing' => $listing->id]) }}" class="btn btn--secondary mt-16"><x-icon name="chat" :size="18" /> Message seller</a>
                @endif
            </div>
        </article>
    </div>
@endsection
