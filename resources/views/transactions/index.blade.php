@extends('layouts.app')

@section('title', 'My Transactions – AgriMarket')

@section('content')
    <div class="seller">
        <div class="seller__body" style="padding:32px">
            <h1 style="text-align:left;font-weight:500;font-size:22px;margin-bottom:22px">My Transactions</h1>

            @forelse ($transactions as $t)
                <article class="card" style="margin-bottom:14px">
                    <a href="{{ route('transactions.show', $t) }}"><strong>{{ $t->transaction_number }}</strong></a>
                    &middot; {{ $t->created_at->format('d-m-Y') }}
                    &middot; Order #{{ $t->order_id }} ({{ $t->order->items->count() }} item(s))
                    &middot; {{ number_format((float) $t->total, 2) }}
                    &middot; {{ $t->paymentMethodLabel() }}
                    &middot; <strong>{{ ucfirst($t->status) }}</strong>
                </article>
            @empty
                <p>You have no transactions yet.</p>
            @endforelse

            {{ $transactions->links() }}
            <p style="margin-top:14px"><a href="{{ route('orders.index') }}">&larr; My orders</a></p>
        </div>
    </div>
@endsection
