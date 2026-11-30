@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Admin Dashboard')

@php
    $line = collect($points)->map(fn ($p) => $p['x'].','.$p['y'])->implode(' ');
    $line = '0,'.$points[0]['y'].' '.$line.' 884,'.$points[6]['y'];
    // Highlight today, or the last day when viewing last week.
    $focus = $points[$lastWeek ? 6 : now()->dayOfWeek];
    $money = fn ($v) => $v >= 1000 ? round($v / 1000, 1).'k' : (string) round($v);
@endphp

@section('content')
<div class="dash">
    <div class="col-l">
        <div class="stats-3" style="margin-top:0">
            @foreach ($stats as [$title, $value, $delta])
                <x-admin.stat-card :title="$title" :value="$value" :delta="$delta" caption="Total · + is last 7 days" />
            @endforeach
        </div>

        <section class="card report">
            <div class="head">
                <h3>Report for {{ $lastWeek ? 'last' : 'this' }} week</h3>
                <div style="display:flex;align-items:center;gap:14px">
                    <form method="get" action="{{ route('admin.dashboard') }}" class="seg">
                        <button @class(['on' => ! $lastWeek]) type="submit" name="week" value="this">This week</button>
                        <button @class(['on' => $lastWeek]) type="submit" name="week" value="last">Last week</button>
                    </form>
                    <x-admin.icon name="dots" :size="22" />
                </div>
            </div>

            <div class="tabs-k">
                @foreach ($weekTotals as $label => $value)
                    <div @class(['on' => $loop->first])><b>{{ $money($value) }}</b><span>{{ $label }}</span></div>
                @endforeach
            </div>

            <div class="chart">
                <div class="y-axis">
                    @foreach (range(5, 0) as $step)<span>{{ $money($max * $step / 5) }}</span>@endforeach
                </div>
                <div class="plot">
                    <svg viewBox="0 0 884 292" preserveAspectRatio="none" role="img" aria-label="Weekly sales chart">
                        <defs>
                            <linearGradient id="area" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#7cc99a" stop-opacity=".55"/>
                                <stop offset="1" stop-color="#7cc99a" stop-opacity=".05"/>
                            </linearGradient>
                        </defs>
                        <polygon points="{{ $line }} 884,292 0,292" fill="url(#area)"/>
                        <polyline points="{{ $line }}" fill="none" stroke="#5db97f" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
                        <line x1="{{ $focus['x'] }}" y1="{{ $focus['y'] }}" x2="{{ $focus['x'] }}" y2="292" stroke="#7cc99a" stroke-dasharray="4 4" vector-effect="non-scaling-stroke"/>
                    </svg>
                    <span class="dot" style="left:{{ $focus['x'] / 8.84 }}%;top:{{ $focus['y'] / 2.92 }}%"></span>
                    <div class="tip" style="left:{{ min(92, max(8, $focus['x'] / 8.84)) }}%;top:28%">{{ now()->startOfWeek(\Carbon\CarbonInterface::SUNDAY)->addDays($lastWeek ? 6 : now()->dayOfWeek)->format('l') }}<br>{{ $money($focus['amount']) }}</div>
                    <div class="x-axis">
                        @foreach (['Sun' => 1.7, 'Mon' => 17.6, 'Tue' => 33.6, 'Wed' => 49.66, 'Thu' => 66, 'Fri' => 81.3, 'Sat' => 96.4] as $day => $x)
                            <span style="left:{{ $x }}%" @class(['bold' => ! $lastWeek && $day === now()->format('D')])>{{ $day }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="col-r" style="display:flex;flex-direction:column;gap:20px">
        <section class="card sales">
            <div class="top" style="display:flex;justify-content:space-between;align-items:center">
                <h3>Total Sales</h3>
                <x-admin.icon name="dots" :size="22" />
            </div>
            <div class="big">₱ {{ number_format($totalSales, 2) }} @if ($weekSales > 0)<small>+{{ $money($weekSales) }}</small>@endif</div>
            <div class="cap">All time &middot; change is the last 7 days</div>
            <div class="bars">
                @foreach ($bars as $h)<i style="height:{{ $h + 10 }}px"></i>@endforeach
            </div>
            <a class="btn-insight" href="{{ route('admin.orders') }}">View Insight</a>
        </section>

        <section class="card top-products">
            <div class="head"><h3>Top Products</h3><a href="{{ route('admin.produce') }}">All product</a></div>
            <form method="get" action="{{ route('admin.dashboard') }}">
                <label class="mini-search"><x-admin.icon name="search" :size="20" /><input type="search" name="product" value="{{ $productTerm }}" placeholder="Search"></label>
            </form>
            @forelse ($topProducts as $product)
                <div class="tp">
                    <img src="{{ $product->listing?->imageUrl() ?? asset(\App\Models\Listing::PLACEHOLDER_IMAGE) }}" alt="">
                    <div><b>{{ $product->name }}</b><small>{{ $product->sold }} sold</small></div>
                    <span class="price">PHP {{ number_format((float) $product->price, 2) }}</span>
                </div>
            @empty
                <p>No sales yet.</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
