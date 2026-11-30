@extends('layouts.admin')

@section('title', 'Users')
@section('heading', $user->name)

@section('content')
<section class="panel">
    <div class="row-h">
        <h2>User Details</h2>
        <a class="btn-line" href="{{ route('admin.users.edit', $user) }}">Edit <x-admin.icon name="edit" :size="22" :stroke="1.5" /></a>
    </div>

    <div class="grid-3">
        @foreach ([
            'User Id' => '#'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'Email' => $user->email,
            'Role' => ucfirst($user->role),
            'Gender' => $user->gender,
            'Birthday' => $user->birthday?->format('d-m-Y'),
            'Phone' => $user->phone,
            'Country' => $user->country,
            'Address' => $user->address,
            'Joined' => $user->created_at->format('d-m-Y'),
            'Listings' => $user->listings_count,
            'Orders' => $user->orders_count,
        ] as $label => $value)
            <div class="fld"><label>{{ $label }}</label><div class="in ro" style="height:auto;min-height:51px;padding-block:8px;line-height:1.3">{{ filled($value) ? $value : '—' }}</div></div>
        @endforeach
    </div>
</section>

<section class="panel">
    <h2>Recent Orders</h2>
    <table class="tbl">
        <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $order) }}">#{{ $order->id }}</a></td>
                    <td>{{ $order->created_at->format('d-m-Y') }}</td>
                    <td>{{ number_format((float) $order->total, 2) }}</td>
                    <td>{{ ucfirst($order->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">No orders yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>
<div class="actions"><a class="cancel" href="{{ route('admin.users') }}">Back to users</a></div>
@endsection
