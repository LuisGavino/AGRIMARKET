{{-- Admin pages use the shared pagination bar. --}}
@props(['paginator'])
<x-pagination :paginator="$paginator" {{ $attributes }} />
