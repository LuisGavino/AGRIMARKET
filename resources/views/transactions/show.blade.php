@extends('layouts.app')

@section('title', $transaction->transaction_number.' – AgriMarket')

@section('content')
    <style>
        .tx-badge{display:inline-block;padding:4px 12px;border-radius:999px;font-size:13px;font-weight:600}
        .tx-badge.pending{background:#fff4d6;color:#8a6100}.tx-badge.completed{background:#e3f6ea;color:#1e7a45}
        .tx-badge.failed{background:#fdecea;color:#b42318}.tx-badge.cancelled{background:#ececec;color:#555}
        .tx-receipt{max-width:640px;background:#fff;border:1px solid #e5e5e5;border-radius:14px;padding:28px}
        .tx-receipt dl{display:grid;grid-template-columns:150px 1fr;gap:6px 14px;margin:16px 0;font-size:14px}.tx-receipt dt{color:#666}
        .tx-receipt table{width:100%;border-collapse:collapse;font-size:14px;margin:12px 0}
        .tx-receipt th,.tx-receipt td{padding:8px 4px;border-bottom:1px solid #eee;text-align:right}
        .tx-receipt th:first-child,.tx-receipt td:first-child{text-align:left}
        .tx-receipt .sum{display:flex;justify-content:space-between;padding:4px 0;font-size:14px}
        .tx-receipt .sum.grand{font-weight:700;font-size:17px;border-top:2px solid #222;margin-top:6px;padding-top:10px}
        @media (max-width:600px){.tx-receipt dl{grid-template-columns:1fr}}
        @media print{.no-print,aside,nav,header{display:none!important}.tx-receipt{border:0}}
    </style>
    <div class="seller">
        <div class="seller__body" style="padding:32px">
            <h1 style="text-align:left;font-weight:500;font-size:22px;margin-bottom:22px" class="no-print">Transaction {{ $transaction->transaction_number }}</h1>
            @include('transactions._receipt')
            <p class="no-print" style="margin-top:16px">
                <button type="button" class="btn btn--gray" onclick="window.print()">Print receipt</button>
                &nbsp; <a href="{{ route('orders.show', $transaction->order_id) }}">View order</a>
                &middot; <a href="{{ route('transactions.index') }}">&larr; My transactions</a>
            </p>
        </div>
    </div>
@endsection
