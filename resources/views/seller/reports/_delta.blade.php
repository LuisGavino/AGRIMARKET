{{-- % change vs the previous period. Shown only when there is earlier data to compare with. --}}
@if ($change !== null)
    @php $up = $change > 0; $flat = $change == 0; @endphp
    <span @class(['delta', 'delta--up' => $up, 'delta--down' => ! $up && ! $flat]) title="Compared with the previous {{ $days }} days">
        @if ($flat)
            0%
        @else
            <x-icon :name="$up ? 'chevron-up' : 'chevron-down'" :size="14" />{{ number_format(abs($change), 1) }}%
        @endif
        <span class="sr-only">{{ $up ? 'up' : ($flat ? 'unchanged' : 'down') }} vs previous period</span>
    </span>
@endif
