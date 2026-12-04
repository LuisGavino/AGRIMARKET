{{-- Numbered pagination bar shared by customer and admin pages: <x-pagination :paginator="$items" /> --}}
@props(['paginator'])

@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = collect([1, $current - 1, $current, $current + 1, $last])
            ->filter(fn ($p) => $p >= 1 && $p <= $last)->unique()->sort()->values();
    @endphp
    <nav {{ $attributes->merge(['class' => 'pager']) }} aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="pn off" aria-disabled="true"><x-icon name="arrow-left" :size="18" /> Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="pn" rel="prev"><x-icon name="arrow-left" :size="18" /> Previous</a>
        @endif

        <div class="nums">
            @foreach ($pages as $i => $page)
                @if ($i > 0 && $page - $pages[$i - 1] > 1)<span class="gap" aria-hidden="true">…</span>@endif
                @if ($page === $current)
                    <span class="on" aria-current="page">{{ $page }}</span>
                @else
                    <a href="{{ $paginator->url($page) }}">{{ $page }}</a>
                @endif
            @endforeach
        </div>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="pn" rel="next">Next <x-icon name="arrow-right" :size="18" /></a>
        @else
            <span class="pn off" aria-disabled="true">Next <x-icon name="arrow-right" :size="18" /></span>
        @endif
    </nav>
@endif
