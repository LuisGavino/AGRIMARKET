{{-- Standard date display: <x-date :value="$order->created_at" /> renders 3 Dec 2026; add :time="true" for the time. --}}
@props(['value', 'time' => false])
@if ($value)
    <time datetime="{{ \Illuminate\Support\Carbon::parse($value)->toIso8601String() }}" {{ $attributes }}>{{ \App\Support\Format::date($value, $time) }}</time>
@else
    <span {{ $attributes }}>—</span>
@endif
