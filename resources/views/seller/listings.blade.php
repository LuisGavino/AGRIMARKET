@extends('layouts.seller')

@section('title', 'My Listings – AgriMarket')

@section('seller_content')
    <div class="seller__head">
        <h1>My Listings</h1>
        @if ($listings->isNotEmpty())
            <a href="{{ route('seller.choose-type') }}" class="btn btn--primary btn--sm"><x-icon name="plus" :size="16" /> New Listing</a>
        @endif
    </div>

    @if ($listings->isNotEmpty())
    <div class="listing-grid">
    @foreach ($listings as $listing)
        <article class="listing">
            <img src="{{ $listing->imageUrl() }}" alt="{{ $listing->name }}" class="listing__img">

            <div class="listing__body">
                <div class="listing__top">
                    <h2 class="listing__title">{{ $listing->name }}</h2>
                    <x-status-badge :status="$listing->status" />
                </div>
                <x-price :amount="$listing->price" class="listing__price" />
                <div class="listing__meta">
                    Listed <x-date :value="$listing->created_at" /> &middot; {{ $listing->quantity }} in stock<br>
                    {{ $listing->category?->name ?? 'Uncategorized' }}@if ($listing->location) &middot; {{ $listing->location }}@endif
                </div>

                <div class="listing__actions">
                    @if ($listing->status === 'active')
                        <form method="post" action="{{ route('seller.sold', $listing) }}" class="contents">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn--secondary btn--sm"><x-icon name="circle-check" :size="16" /> Mark as sold</button>
                        </form>
                    @endif
                    @if ($listing->status === 'sold')
                        <form method="post" action="{{ route('seller.relist', $listing) }}" class="contents">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn--secondary btn--sm"><x-icon name="circle-check" :size="16" /> Relist</button>
                        </form>
                    @endif
                    <a href="{{ route('seller.edit', $listing) }}" class="btn btn--secondary btn--sm"><x-icon name="edit" :size="16" /> Edit</a>
                    @if ($listing->status === 'active')
                        <button type="button" class="btn btn--secondary btn--sm" data-share="{{ route('products.show', $listing) }}" data-share-title="{{ $listing->name }} – AgriMarket">
                            <x-icon name="share" :size="16" /> <span data-share-label>Share</span>
                        </button>
                    @else
                        <button type="button" class="btn btn--secondary btn--sm" disabled title="Only active listings have a public page to share"><x-icon name="share" :size="16" /> Share</button>
                    @endif
                    <button type="button" class="btn btn--secondary btn--sm" disabled title="Not available yet"><x-icon name="trending-up" :size="16" /> Advertise</button>
                    <form method="post" action="{{ route('seller.destroy', $listing) }}" class="contents"
                          data-confirm="“{{ $listing->name }}” will be permanently deleted. This can't be undone."
                          data-confirm-title="Delete this listing?">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn--danger btn--sm"><x-icon name="trash" :size="16" /> Delete</button>
                    </form>
                </div>
            </div>
        </article>
    @endforeach
    </div>
    @else
        <x-empty-state icon="tag" title="You have no listings yet"
            text="List your produce, livestock or services and reach buyers across AgriMarket."
            action="Create Your First Listing" :href="route('seller.choose-type')" />
    @endif
@endsection
