@extends('layouts.admin')

@section('title', 'Users')
@section('heading', $user->name)

@section('content')
<section class="panel">
    <div class="row-h">
        <h2>User Details</h2>
        <a class="btn btn--secondary" href="{{ route('admin.users.edit', $user) }}">Edit <x-admin.icon name="edit" :size="22" :stroke="1.5" /></a>
    </div>

    <div class="grid-3">
        @foreach ([
            'User Id' => '#'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'Email' => $user->email,
            'Role' => ucfirst($user->role),
            'Gender' => $user->gender,
            'Birthday' => $user->birthday ? \App\Support\Format::date($user->birthday) : null,
            'Phone' => $user->phone,
            'Country' => $user->country,
            'Address' => $user->address,
            'Joined' => \App\Support\Format::date($user->created_at),
            'Listings' => $user->listings_count,
            'Orders' => $user->orders_count,
        ] as $label => $value)
            <div class="fld"><label>{{ $label }}</label><div class="in ro ro--multi">{{ filled($value) ? $value : '—' }}</div></div>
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
                    <td><x-date :value="$order->created_at" /></td>
                    <td><x-price :amount="$order->total" /></td>
                    <td><x-status-badge :status="$order->status" /></td>
                </tr>
            @empty
                <tr><td colspan="4">No orders yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>
<div class="actions"><a class="cancel" href="{{ route('admin.users') }}">Back to users</a></div>
@endsection
