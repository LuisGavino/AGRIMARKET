{{-- Receipt shared by the admin and customer detail pages. Expects $transaction with customer and order.items loaded. --}}
@php($order = $transaction->order)
<article class="tx-receipt">
    <h2>AgriMarket Receipt</h2>
    <div><span class="tx-badge {{ $transaction->status }}">{{ ucfirst($transaction->status) }}</span></div>

    <dl>
        <dt>Transaction ID</dt><dd>{{ $transaction->transaction_number }}</dd>
        <dt>Order</dt><dd>#{{ $order->id }} ({{ ucfirst($order->status) }})</dd>
        <dt>Date</dt><dd>{{ $transaction->created_at->format('d-m-Y H:i') }}</dd>
        <dt>Customer</dt><dd>{{ $transaction->customer?->name }}@if ($transaction->customer?->email) &middot; {{ $transaction->customer->email }}@endif</dd>
        @if ($order->shipping_name)
            <dt>Deliver to</dt><dd>{{ $order->shipping_name }}, {{ $order->shipping_address }} ({{ $order->shipping_phone }})</dd>
        @endif
        <dt>Payment method</dt><dd>{{ $transaction->paymentMethodLabel() }}</dd>
        <dt>Reference no.</dt><dd>{{ $transaction->payment_reference ?: '—' }}</dd>
        @if ($transaction->paid_at)
            <dt>Paid on</dt><dd>{{ $transaction->paid_at->format('d-m-Y H:i') }}</dd>
        @endif
    </dl>

    <table>
        <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Amount</th></tr></thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->name }}</td>
                    <td>{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format((float) $item->unit_price * $item->quantity, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sum"><span>Subtotal</span><span>{{ number_format((float) $transaction->subtotal, 2) }}</span></div>
    <div class="sum"><span>Shipping fee</span><span>{{ number_format((float) $transaction->additional_charges, 2) }}</span></div>
    <div class="sum grand"><span>Total</span><span>{{ number_format((float) $transaction->total, 2) }}</span></div>
</article>
