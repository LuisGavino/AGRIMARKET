@extends('layouts.app')

@section('title', 'My Transactions – AgriMarket')

@section('content')
    <div class="page">
        <header class="page__head">
            <div>
                <h1 class="page__title">My Transactions</h1>
                <p class="page__subtitle">Payment records and receipts for your orders.</p>
            </div>
            <a href="{{ route('orders.index') }}" class="btn btn--secondary btn--sm"><x-icon name="bag" :size="16" /> My Orders</a>
        </header>

        @if ($transactions->isEmpty())
            <x-empty-state icon="receipt" title="No transactions available"
                text="A transaction and receipt are created each time you check out."
                action="Browse Products" :href="route('products')" />
        @else
            <div class="table-wrap panel">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Transaction</th><th>Date</th><th>Order</th><th>Payment</th>
                            <th class="num">Total</th><th>Status</th><th><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $t)
                            <tr>
                                <td data-label="Transaction"><a href="{{ route('transactions.show', $t) }}" class="strong-link">{{ $t->transaction_number }}</a></td>
                                <td data-label="Date"><x-date :value="$t->created_at" /></td>
                                <td data-label="Order">#{{ $t->order_id }} <span class="muted">({{ $t->order->items->count() }} {{ \Illuminate\Support\Str::plural('item', $t->order->items->count()) }})</span></td>
                                <td data-label="Payment">{{ $t->paymentMethodLabel() }}</td>
                                <td data-label="Total" class="num"><x-price :amount="$t->total" /></td>
                                <td data-label="Status"><x-status-badge :status="$t->status" /></td>
                                <td><a href="{{ route('transactions.show', $t) }}" class="btn btn--secondary btn--sm">Receipt</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$transactions" />
        @endif
    </div>
@endsection
