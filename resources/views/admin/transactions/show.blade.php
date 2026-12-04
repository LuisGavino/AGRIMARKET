@extends('layouts.admin')

@section('title', 'Transactions')
@section('heading', $transaction->transaction_number)

@section('content')
<section class="panel">
    @include('transactions._receipt')
    <div class="actions no-print actions--center">
        <button type="button" class="btn btn--primary" data-print>Print receipt</button>
    </div>
</section>

<section class="panel no-print">
    <h2>Update Status</h2>
    @if ($transaction->allowedNextStatuses())
        <form method="post" action="{{ route('admin.transactions.status', $transaction) }}" class="status-form"
              data-confirm="This cannot be undone." data-confirm-title="Change transaction status?" data-confirm-button="Update status" data-loading="Saving...">
            @csrf @method('PATCH')
            <div class="fld fld--220">
                <select class="in" name="status" aria-label="New status">
                    @foreach ($transaction->allowedNextStatuses() as $next)
                        <option value="{{ $next }}" data-confirm="Change this transaction to {{ $next }}? {{ $next === 'cancelled' ? 'The order will be cancelled and its stock returned.' : 'This cannot be undone.' }}">{{ ucfirst($next) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fld fld--260">
                <input class="in" type="text" name="payment_reference" maxlength="100" value="{{ old('payment_reference', $transaction->payment_reference) }}" placeholder="Payment reference (required for GCash when completing)">
                @error('payment_reference')<div class="err">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn--primary" type="submit">Update</button>
        </form>
        <p class="note">Completed and cancelled transactions are final. Cancelling also cancels the order and returns its stock. Paid orders cannot be cancelled.</p>
    @else
        <p>This transaction is {{ $transaction->status }} and its status can no longer be changed.</p>
    @endif
    @if ($transaction->statusChangedBy)
        <p class="note">Last changed by {{ $transaction->statusChangedBy->name }}.</p>
    @endif
</section>

<section class="panel no-print">
    <h2>Order Status History</h2>
    <table class="tbl">
        <thead><tr><th>When</th><th>From</th><th>To</th><th>Changed by</th></tr></thead>
        <tbody>
            @forelse ($transaction->order->histories as $history)
                <tr>
                    <td><x-date :value="$history->created_at" :time="true" /></td>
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
