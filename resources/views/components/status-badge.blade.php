{{-- Coloured status pill for orders and transactions: <x-status-badge :status="$order->status" /> --}}
@props(['status'])
@php
    $status = strtolower((string) $status);
    $tone = match ($status) {
        'pending' => 'warning',
        'confirmed' => 'info',
        'shipped' => 'blue',
        'delivered', 'completed', 'active' => 'success',
        'failed' => 'danger',
        default => 'neutral', // cancelled, sold, inactive
    };
@endphp
<span {{ $attributes->merge(['class' => "status-badge status-badge--$tone"]) }}>{{ ucfirst($status) }}</span>
