@props(['name', 'price', 'image' => 'product-green-apple.png', 'rating' => 4, 'src' => null, 'href' => null, 'listing' => null])
<article class="product-card">
    <div class="product-card__quick">
        @if ($listing)
            <form method="post" action="{{ route('wishlist.store', $listing) }}" style="display:contents">
                @csrf
                <button type="submit" aria-label="Add to wishlist"><x-icon name="heart" :size="16" /></button>
            </form>
        @else
            <button type="button" aria-label="Add to wishlist"><x-icon name="heart" :size="16" /></button>
        @endif
        @if ($href)
            <form method="get" action="{{ $href }}" style="display:contents">
                <button type="submit" aria-label="Quick view"><x-icon name="eye" :size="16" /></button>
            </form>
        @else
            <button type="button" aria-label="Quick view"><x-icon name="eye" :size="16" /></button>
        @endif
    </div>

    <img src="{{ $src ?? asset('images/products/' . $image) }}" alt="{{ $name }}" class="product-card__img">

    <div class="product-card__body">
        <div>
            <div class="product-card__name">@if ($href)<a href="{{ $href }}">{{ $name }}</a>@else{{ $name }}@endif</div>
            <div class="product-card__price">{{ $price }}</div>
            <div class="product-card__stars" aria-label="{{ $rating }} out of 5">
                {!! str_repeat('★', $rating) !!}<span class="off">{!! str_repeat('★', 5 - $rating) !!}</span>
            </div>
        </div>
        @if ($listing)
            <form method="post" action="{{ route('wishlist.store', $listing) }}" style="display:contents">
                @csrf <input type="hidden" name="go" value="1">
                <button type="submit" class="product-card__bag" aria-label="Add to cart"><x-icon name="bag" :size="18" /></button>
            </form>
        @else
            <button type="button" class="product-card__bag" aria-label="Add to cart"><x-icon name="bag" :size="18" /></button>
        @endif
    </div>
</article>
