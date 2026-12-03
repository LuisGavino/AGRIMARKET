@extends('layouts.admin')

@section('title', 'Transactions')
@section('heading', $transaction->transaction_number)

@section('content')
<section class="panel">
    @include('transactions._receipt')
    <div class="actions no-print" style="margin-top:18px;text-align:center">
        <button type="button" class="btn-blue" onclick="window.print()">Print receipt</button>
    </div>
</section>

<section class="panel no-print">
    <h2>Update Status</h2>
    @if ($transaction->allowedNextStatuses())
        <form method="post" action="{{ route('admin.transactions.status', $transaction) }}" style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap"
              onsubmit="if(!confirm('Change this transaction to '+this.status.value+'? '+(this.status.value==='cancelled'?'The order will be cancelled and its stock returned.':'This cannot be undone.'))) return false; this.querySelector('button').disabled=true; this.querySelector('button').textContent='Saving…';">
            @csrf @method('PATCH')
            <div class="fld" style="min-width:220px">
                <select class="in" name="status" aria-label="New status">
                    @foreach ($transaction->allowedNextStatuses() as $next)
                        <option value="{{ $next }}">{{ ucfirst($next) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fld" style="min-width:260px">
                <input class="in" type="text" name="payment_reference" maxlength="100" value="{{ old('payment_reference', $transaction->payment_reference) }}" placeholder="Payment reference (required for GCash when completing)">
                @error('payment_reference')<div class="err">{{ $message }}</div>@enderror
            </div>
            <button class="btn-blue" type="submit">Update</button>
        </form>
        <p style="margin-top:12px;font-size:13px">Completed and cancelled transactions are final. Cancelling also cancels the order and returns its stock. Paid orders cannot be cancelled.</p>
    @else
        <p>This transaction is {{ $transaction->status }} and its status can no longer be changed.</p>
    @endif
    @if ($transaction->statusChangedBy)
        <p style="margin-top:8px;font-size:13px">Last changed by {{ $transaction->statusChangedBy->name }}.</p>
    @endif
</section>

<section class="panel no-print">
    <h2>Order Status History</h2>
    <table class="tbl">
        <thead><tr><th>When</th><th>From</th><th>To</th><th>Changed by</th></tr></thead>
        <tbody>
            @forelse ($transaction->order->histories as $history)
                <tr>
                    <td>{{ $history->created_at->format('d-m-Y H:i') }}</td>
                    <td>{{ $history->from_status ? ucfirst($history->from_status) : '—' }}</td>
                    <td>{{ ucfirst($history->to_status) }}</td>
                    <td>{{ $history->changedBy?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No status changes yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>
<div class="actions no-print"><a class="cancel" href="{{ route('admin.transactions') }}">Back to transactions</a> &middot; <a class="cancel" href="{{ route('admin.orders.show', $transaction->order_id) }}">View order</a></div>
@endsection
