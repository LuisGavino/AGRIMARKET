@extends('layouts.admin')

@section('title', $config['label'])
@section('heading', $listing->name)

@section('content')
<section class="panel">
    <div class="row-h">
        <h2>{{ $config['label'] }} Details</h2>
        <a class="btn btn--secondary" href="{{ route($config['route'].'.edit', $listing) }}">Edit <x-admin.icon name="edit" :size="22" :stroke="1.5" /></a>
    </div>

    <img class="thumb" src="{{ $listing->imageUrl() }}" alt="{{ $listing->name }}" class="mb-16">

    <div class="grid-3">
        <div class="fld"><label>Category</label><div class="in ro">{{ $listing->category?->name ?? '—' }}</div></div>
        <div class="fld"><label>Price</label><div class="in ro"><x-price :amount="$listing->price" /></div></div>
        <div class="fld"><label>Quantity</label><div class="in ro">{{ $listing->quantity }}</div></div>
        <div class="fld"><label>Status</label><div class="in ro"><x-status-badge :status="$listing->status" /></div></div>
        <div class="fld"><label>Seller</label><div class="in ro">{{ $listing->seller?->name ?? '—' }}</div></div>
        <div class="fld"><label>Location</label><div class="in ro">{{ $listing->location ?? '—' }}</div></div>
        @foreach ($config['fields'] as $field => $label)
            <div class="fld"><label>{{ $label }}</label><div class="in ro">{{ $field === 'harvest_date' ? \App\Support\Format::date($listing->harvest_date) : ($listing->{$field} ?? '—') }}</div></div>
        @endforeach
    </div>
    @if ($listing->description)
        <div class="fld mt-16"><label>Description</label><div class="in ro ro--multi">{{ $listing->description }}</div></div>
    @endif
    <div class="actions"><a class="cancel" href="{{ route($config['route']) }}">Back</a></div>
</section>

<section class="panel">
    <h2>Stock History</h2>
    <table class="tbl">
        <thead><tr><th>When</th><th>Change</th><th>In Stock After</th><th>Reason</th><th>By</th></tr></thead>
        <tbody>
            @forelse ($movements as $movement)
                <tr>
                    <td><x-date :value="$movement->created_at" :time="true" /></td>
                    <td>{{ $movement->change > 0 ? '+' : '' }}{{ $movement->change }}</td>
                    <td>{{ $movement->quantity_after }}</td>
                    <td>{{ ucfirst($movement->reason) }}{{ $movement->order_id ? ' (#'.$movement->order_id.')' : '' }}</td>
                    <td>{{ $movement->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No stock changes recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>
@endsection
