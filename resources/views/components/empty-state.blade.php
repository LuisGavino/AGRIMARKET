{{-- Friendly empty state: icon, heading, short explanation and an optional action button. --}}
@props(['icon' => 'inbox', 'title', 'text' => null, 'action' => null, 'href' => null, 'admin' => false])
<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <div class="empty-state__icon">
        @if ($admin)
            <x-admin.icon :name="$icon" :size="34" />
        @else
            <x-icon :name="$icon" :size="34" />
        @endif
    </div>
    <h2 class="empty-state__title">{{ $title }}</h2>
    @if ($text)<p class="empty-state__text">{{ $text }}</p>@endif
    {{ $slot }}
    @if ($action && $href)
        <a href="{{ $href }}" class="btn btn--primary">{{ $action }}</a>
    @endif
</div>
