{{-- Section title; the "View All" link is shown only when a destination is given. --}}
@props(['title', 'href' => null, 'subtitle' => null])
<div class="section-heading">
    <div>
        <h2>{{ $title }}</h2>
        @if ($subtitle)<p class="section-heading__sub">{{ $subtitle }}</p>@endif
    </div>
    @if ($href)
        <a href="{{ $href }}" class="section-heading__link">
            View All <x-icon name="arrow-right" :size="16" />
        </a>
    @endif
</div>
