@extends('layouts.admin')

@section('title', 'Orders')
@section('heading', 'Order #'.$order->id)

@section('content')
<section class="panel">
    <h2>Order Details</h2>
    <div class="grid-3">
        <div class="fld"><label>Customer</label><div class="in ro">{{ $order->user?->name }}</div></div>
        <div class="fld"><label>Email</label><div class="in ro">{{ $order->user?->email }}</div></div>
        <div class="fld"><label>Status</label><div class="in ro"><x-status-badge :status="$order->status" /></div></div>
        <div class="fld"><label>Placed</label><div class="in ro"><x-date :value="$order->created_at" :time="true" /></div></div>
        <div class="fld"><label>Total</label><div class="in ro"><x-price :amount="$order->total" /></div></div>
        @if ($order->shipping_name)
            <div class="fld"><label>Deliver To</label><div class="in ro">{{ $order->shipping_name }}</div></div>
            <div class="fld"><label>Phone</label><div class="in ro">{{ $order->shipping_phone }}</div></div>
            <div class="fld"><label>Address</label><div class="in ro ro--multi">{{ $order->shipping_address }}</div></div>
            <div class="fld"><label>Payment Method (not collected online)</label><div class="in ro">{{ \App\Models\Order::PAYMENT_METHODS[$order->payment_method] ?? '—' }}</div></div>
            <div class="fld"><label>Shipping Fee</label><div class="in ro"><x-price :amount="$order->shipping_fee" /></div></div>
            <div class="fld"><label>E-Receipt Requested</label><div class="in ro">{{ $order->wants_receipt ? 'Yes' : 'No' }}</div></div>
            @if ($order->buyer_note)
                <div class="fld"><label>Message</label><div class="in ro ro--multi">{{ $order->buyer_note }}</div></div>
            @endif
        @endif
    </div>
</section>

<section class="panel">
    <h2>Items</h2>
    <table class="tbl">
        <thead><tr><th>Product</th><th>Unit Price</th><th>Quantity</th><th>Subtotal</th></tr></thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td><x-price :amount="$item->unit_price" /></td>
                    <td>{{ $item->quantity }}</td>
                    <td><x-price :amount="(float) $item->unit_price * $item->quantity" /></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</section>

<section class="panel">
    <h2>Update Status</h2>
    @if ($order->allowedNextStatuses())
        <form method="post" action="{{ route('admin.orders.status', $order) }}" class="status-form"
              data-confirm="This status change will be saved." data-confirm-title="Change order status?" data-confirm-button="Update status" data-loading="Saving...">
            @csrf @method('PATCH')
            <div class="fld fld--220">
                <select class="in" name="status" aria-label="New status">
                    @foreach ($order->allowedNextStatuses() as $next)
                        <option value="{{ $next }}" data-confirm="Change order #{{ $order->id }} to {{ $next }}?{{ $next === 'cancelled' ? ' Cancelled orders are final.' : '' }}">{{ ucfirst($next) }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn--primary" type="submit">Update</button>
        </form>
    @else
        <p>This order is {{ $order->status }} and its status can no longer be changed.</p>
    @endif
</section>

<section class="panel">
    <h2>Status History</h2>
    <table class="tbl">
        <thead><tr><th>When</th><th>From</th><th>To</th><th>Changed by</th></tr></thead>
        <tbody>
            @forelse ($order->histories as $history)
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
<div class="actions"><a class="cancel" href="{{ route('admin.orders') }}">Back to orders</a></div>
@endsection
