@extends('layouts.app')

@section('title', 'Check Out – AgriMarket')

@section('content')
    <div class="checkout">
        {{-- Left: order summary + payment method --}}
        <section class="checkout__left">
            <h2>Summary of your orders</h2>
            <p class="hint">Check your item and select method of shipping for better experience order of item</p>

            @if ($errors->any())
                <div class="errors" role="alert"><ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul></div>
            @endif

            <div class="order-box">
                @forelse ($items as $item)
                    <div class="order-item">
                        <img src="{{ $item->listing->imageUrl() }}" alt="{{ $item->listing->name }}">
                        <div>
                            <strong>{{ $item->listing->name }}</strong>
                            <span>₱ {{ number_format((float) $item->listing->price, 2) }} &times; {{ $item->quantity }}</span>
                        </div>
                        <form method="post" action="{{ route('wishlist.destroy', $item) }}" style="display:contents">
                            @csrf @method('DELETE')
                            <button type="submit" class="trash" aria-label="Remove {{ $item->listing->name }}"><x-icon name="trash" :size="18" /></button>
                        </form>
                    </div>
                @empty
                    <p>Your wishlist is empty. <a href="{{ route('products') }}" class="link">Browse products</a></p>
                @endforelse
            </div>

            <div class="pay-title">Select Payment <x-icon name="alert-circle" :size="18" /></div>

            <label @class(['pay-option', 'is-selected' => old('payment_method', 'cod') === 'cod'])>
                <input type="radio" name="payment_method" value="cod" form="checkout-form" @checked(old('payment_method', 'cod') === 'cod')>
                <img src="{{ asset('images/icons/cash-on-delivery.png') }}" alt="">
                <span class="pay-option__name">Cash on Delivery</span>
                @if ((float) $shipping === 0.0 && $items->isNotEmpty())
                    <span class="pay-option__tag">Free<br>delivery</span>
                @endif
                <small>Delivery in 2-3 working days</small>
            </label>

            <label @class(['pay-option', 'is-selected' => old('payment_method') === 'gcash'])>
                <input type="radio" name="payment_method" value="gcash" form="checkout-form" @checked(old('payment_method') === 'gcash')>
                <img src="{{ asset('images/icons/gcash.png') }}" alt="">
                <span class="pay-option__name">Pay using Gcash</span>
                <span class="pay-option__amount">₱ {{ number_format($total, 2) }}</span>
                <small>Delivery in 2-3 working days</small>
            </label>
        </section>

        {{-- Right: payment details --}}
        <section class="checkout__right">
            <h2>Payment details</h2>
            <p class="hint">Complete your purchase item by providing your new payment details order</p>

            <form class="checkout__form" id="checkout-form" action="{{ route('checkout.store') }}" method="post">
                @csrf
                <input type="hidden" name="expected_total" value="{{ number_format($total, 2, '.', '') }}">
                <div>
                    <label for="full_name">Full Name</label>
                    <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $user->name) }}" placeholder="Last Name, First Name, Middle Initial (Optional)" required maxlength="255">
                </div>
                <div>
                    <label for="address">Address</label>
                    <input type="text" id="address" name="address" value="{{ old('address', $user->address) }}" placeholder="House No. 123, Street Name, City, Province" required maxlength="255">
                </div>

                <div class="checkout__grid">
                    <div>
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="09123456789" required maxlength="30">
                    </div>
                    <div>
                        <label for="message">Message to Seller</label>
                        <input type="text" id="message" name="message" value="{{ old('message') }}" maxlength="500">
                    </div>
                    <div>
                        <label for="receipt">Request E-Receipt</label>
                        <input type="checkbox" id="receipt" name="receipt" value="1" class="checkout__receipt" @checked(old('receipt'))>
                    </div>
                    <div style="align-self:end">
                        <button type="button" class="btn btn--blue-soft" style="width:100%;height:56px;font-size:18px" onclick="const a=document.getElementById('address');a.focus();a.select()">Change Address</button>
                    </div>
                </div>

                <div class="checkout__summary">
                    <div><span>Subtotal</span><span>₱ {{ number_format($subtotal, 2) }}</span></div>
                    <div><span>Shipping Fee</span><span>₱ {{ number_format($shipping, 2) }}</span></div>
                    <div class="total"><span>Total</span><span>₱ {{ number_format($total, 2) }}</span></div>
                </div>

                <button type="submit" class="btn btn--blue-soft checkout__pay" @disabled($items->isEmpty())>Pay ₱ {{ number_format($total, 2) }}</button>
            </form>
        </section>
    </div>
@endsection
