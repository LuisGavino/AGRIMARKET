@extends('layouts.app')

@section('title', $transaction->transaction_number.' – AgriMarket')

@section('content')
    <div class="page">
        <a href="{{ route('transactions.index') }}" class="back-link no-print"><x-icon name="arrow-left" :size="16" /> Back to my transactions</a>

        <header class="page__head no-print">
            <h1 class="page__title">Transaction {{ $transaction->transaction_number }}</h1>
        </header>

        @include('transactions._receipt')

        <div class="action-row no-print">
            <button type="button" class="btn btn--primary" data-print>Print receipt</button>
            <a href="{{ route('orders.show', $transaction->order_id) }}" class="btn btn--secondary">View order</a>
        </div>
    </div>
@endsection
