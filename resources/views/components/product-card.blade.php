{{-- Product tile for the products grid. Expects an active Listing. --}}
@props(['listing'])
@php
    $href = route('products.show', $listing);
    $isOwn = $listing->seller_id !== null && $listing->seller_id === auth()->id();
    $inStock = $listing->quantity > 0;
@endphp
<article class="product-card">
    @if ($inStock && ! $isOwn)
        <div class="product-card__quick">
            <form method="post" action="{{ route('wishlist.store', $listing) }}" class="contents">
                @csrf
                <button type="submit" aria-label="Save {{ $listing->name }} to Wishlist / Cart" title="Save to Wishlist / Cart"><x-icon name="heart" :size="16" /></button>
            </form>
            <a href="{{ $href }}" aria-label="View {{ $listing->name }}" title="View details"><x-icon name="eye" :size="16" /></a>
        </div>
    @endif

    <a href="{{ $href }}" class="product-card__media">
        <img src="{{ $listing->imageUrl() }}" alt="{{ $listing->name }}" class="product-card__img" loading="lazy">
    </a>

    <div class="product-card__body">
        <div>
            <div class="product-card__name"><a href="{{ $href }}">{{ $listing->name }}</a></div>
            <x-price :amount="$listing->price" class="product-card__price" />
            @if (! $inStock)
                <div class="product-card__stock">Out of stock</div>
            @elseif ($listing->quantity <= \App\Models\Listing::LOW_STOCK_THRESHOLD)
                <div class="product-card__stock product-card__stock--low">Only {{ $listing->quantity }} left</div>
            @endif
        </div>
        @if ($inStock && ! $isOwn)
            <form method="post" action="{{ route('wishlist.store', $listing) }}" class="contents">
                @csrf <input type="hidden" name="go" value="1">
                <button type="submit" class="product-card__bag" aria-label="Add {{ $listing->name }} to Wishlist / Cart and open it" title="Add to Wishlist / Cart"><x-icon name="bag" :size="18" /></button>
            </form>
        @endif
    </div>
</article>
