@extends('layouts.admin')

@section('title', 'Transactions')
@section('heading', 'Manage Transactions')

@section('content')
<div class="stats-5">
    <x-admin.stat-card title="Total Transactions" :value="number_format($stats['total'])" />
    <x-admin.stat-card title="Total Revenue" :value="'₱'.number_format($stats['revenue'], 2)" caption="Completed payments only" />
    <x-admin.stat-card title="Completed" :value="number_format($stats['completed'])" />
    <x-admin.stat-card title="Pending" :value="number_format($stats['pending'])" />
    <x-admin.stat-card title="Cancelled" :value="number_format($stats['cancelled'])" />
</div>

<section class="table-card pad">
    <form method="get" action="{{ route('admin.transactions') }}" class="tx-filters" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Loading…'">
        <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search transaction ID or customer" aria-label="Search">
        <select name="status" aria-label="Status">
            <option value="">All statuses</option>
            @foreach (\App\Models\Transaction::STATUSES as $s)
                <option value="{{ $s }}" @selected($filters['status'] === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
        <select name="payment_method" aria-label="Payment method">
            <option value="">All payment methods</option>
            @foreach (\App\Models\Order::PAYMENT_METHODS as $key => $label)
                <option value="{{ $key }}" @selected($filters['payment_method'] === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ $filters['from'] }}" aria-label="From date">
        <input type="date" name="to" value="{{ $filters['to'] }}" aria-label="To date">
        <select name="sort" aria-label="Sort by">
            <option value="date" @selected($filters['sort'] === 'date')>Sort: Date</option>
            <option value="amount" @selected($filters['sort'] === 'amount')>Sort: Amount</option>
        </select>
        <select name="dir" aria-label="Direction">
            <option value="desc" @selected($filters['dir'] === 'desc')>Newest / Highest</option>
            <option value="asc" @selected($filters['dir'] === 'asc')>Oldest / Lowest</option>
        </select>
        <button class="btn-blue" type="submit">Apply</button>
        <a href="{{ route('admin.transactions') }}">Reset</a>
    </form>
    @error('q')<div class="errors" role="alert">{{ $message }}</div>@enderror
    @error('to')<div class="errors" role="alert">{{ $message }}</div>@enderror

    <div class="tx-table">
        <table class="lst">
            <thead>
                <tr><th>Transaction ID</th><th style="text-align:left">Customer</th><th style="text-align:left">Order Details</th><th>Total Amount</th><th>Payment Method</th><th>Transaction Date</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                @forelse ($transactions as $t)
                    <tr>
                        <td>{{ $t->transaction_number }}</td>
                        <td class="prod"><div><span>{{ $t->customer?->name }}</span></div></td>
                        <td style="text-align:left">
                            Order #{{ $t->order_id }} &middot; {{ $t->order->items->count() }} item(s)
                            <br><small>{{ $t->order->items->take(2)->pluck('name')->implode(', ') }}{{ $t->order->items->count() > 2 ? '…' : '' }}</small>
                        </td>
                        <td>{{ number_format((float) $t->total, 2) }}</td>
                        <td>{{ $t->paymentMethodLabel() }}</td>
                        <td>{{ $t->created_at->format('d-m-Y H:i') }}</td>
                        <td><span class="tx-badge {{ $t->status }}">{{ ucfirst($t->status) }}</span></td>
                        <td><span class="acts"><a href="{{ route('admin.transactions.show', $t) }}" aria-label="View details"><x-admin.icon name="eye" :size="24" :stroke="1.5" /></a></span></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="tx-empty">No transactions found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-admin.pagination :paginator="$transactions" />
</section>
@endsection
