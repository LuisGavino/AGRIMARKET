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
                            <span><x-price :amount="$item->listing->price" /> &times; {{ $item->quantity }}</span>
                        </div>
                        <form method="post" action="{{ route('wishlist.destroy', $item) }}" class="contents"
                              data-confirm="{{ $item->listing->name }} will be removed from your Wishlist / Cart." data-confirm-title="Remove this item?" data-confirm-button="Remove">
                            @csrf @method('DELETE')
                            <button type="submit" class="icon-btn icon-btn--danger order-item__remove" aria-label="Remove {{ $item->listing->name }}" title="Remove"><x-icon name="trash" :size="18" /></button>
                        </form>
                    </div>
                @empty
                    <x-empty-state icon="cart" title="Your Wishlist / Cart is empty" text="Add products before checking out." action="Browse Products" :href="route('products')" />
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
                <x-price :amount="$total" class="pay-option__amount" />
                <small>Delivery in 2-3 working days</small>
            </label>
        </section>

        {{-- Right: payment details --}}
        <section class="checkout__right">
            <h2>Payment details</h2>
            <p class="hint">Complete your purchase item by providing your new payment details order</p>

            <form class="checkout__form" id="checkout-form" action="{{ route('checkout.store') }}" method="post" data-loading="Processing...">
                @csrf
                <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">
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
                    <div class="checkout__change">
                        <button type="button" class="btn btn--secondary btn--block btn--lg" data-focus-field="address">Change Address</button>
                    </div>
                </div>

                <div class="checkout__summary">
                    <div><span>Subtotal</span><x-price :amount="$subtotal" /></div>
                    <div><span>Shipping Fee</span><x-price :amount="$shipping" /></div>
                    <div class="total"><span>Total</span><x-price :amount="$total" /></div>
                </div>

                <button type="submit" class="btn btn--primary btn--lg checkout__pay" @disabled($items->isEmpty())>Pay {{ \App\Support\Format::money($total) }}</button>
            </form>
        </section>
    </div>
@endsection
