{{-- Receipt shared by the admin and customer detail pages. Expects $transaction with customer and order.items loaded. --}}
@php($order = $transaction->order)
<article class="tx-receipt">
    <h2>AgriMarket Receipt</h2>
    <x-status-badge :status="$transaction->status" />

    <dl>
        <dt>Transaction ID</dt><dd>{{ $transaction->transaction_number }}</dd>
        <dt>Order</dt><dd>#{{ $order->id }} ({{ ucfirst($order->status) }})</dd>
        <dt>Date</dt><dd><x-date :value="$transaction->created_at" :time="true" /></dd>
        <dt>Customer</dt><dd>{{ $transaction->customer?->name }}@if ($transaction->customer?->email) &middot; {{ $transaction->customer->email }}@endif</dd>
        @if ($order->shipping_name)
            <dt>Deliver to</dt><dd>{{ $order->shipping_name }}, {{ $order->shipping_address }} ({{ $order->shipping_phone }})</dd>
        @endif
        <dt>Payment method</dt><dd>{{ $transaction->paymentMethodLabel() }}</dd>
        <dt>Reference no.</dt><dd>{{ $transaction->payment_reference ?: '—' }}</dd>
        @if ($transaction->paid_at)
            <dt>Paid on</dt><dd><x-date :value="$transaction->paid_at" :time="true" /></dd>
        @endif
    </dl>

    <table>
        <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Amount</th></tr></thead>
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

    <div class="sum"><span>Subtotal</span><x-price :amount="$transaction->subtotal" /></div>
    <div class="sum"><span>Shipping fee</span><x-price :amount="$transaction->additional_charges" /></div>
    <div class="sum grand"><span>Total</span><x-price :amount="$transaction->total" /></div>
</article>
