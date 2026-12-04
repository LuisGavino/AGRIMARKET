@extends('layouts.public')

@section('title', 'Terms & Policy – AgriMarket')
@section('body_class', 'public--gradient')

@section('content')
    <div class="products-wrap">
        <article class="legal panel">
            <h1 class="page__title">Terms &amp; Policy</h1>
            <p class="page__subtitle">Last updated <x-date value="2026-12-04" /></p>

            <h2>1. About AgriMarket</h2>
            <p>AgriMarket Hub is a marketplace that connects rural producers, livestock raisers and agricultural service providers with buyers. AgriMarket provides the platform; each listing is offered by its seller.</p>

            <h2>2. Your account</h2>
            <p>Give accurate information when you sign up and keep your password private. You are responsible for activity under your account. Tell an administrator if you believe your account has been misused.</p>

            <h2>3. Listings and sellers</h2>
            <p>Sellers must describe products and services honestly, including price, quantity, condition and location, and may only list items they are allowed to sell. Administrators may edit, deactivate or remove listings that break these terms.</p>

            <h2>4. Orders and payment</h2>
            <p>Placing an order records your purchase request and delivery details. AgriMarket does not collect online payments: Cash on Delivery and GCash are settled directly with the seller. Pending orders can be cancelled from <em>My Orders</em>.</p>

            <h2>5. Privacy</h2>
            <p>We store the details you provide (name, e-mail, phone, address and order history) only to run your account and deliver your orders. Your delivery details are shared with the sellers of the items you order. We do not sell your personal information.</p>

            <h2>6. Acceptable use</h2>
            <p>Do not post false, illegal or harmful content, try to access other people's accounts, or interfere with the platform.</p>

            <h2>7. Changes</h2>
            <p>These terms may be updated as AgriMarket develops. Continuing to use AgriMarket after a change means you accept the updated terms.</p>

            <div class="action-row">
                <a href="{{ route('products') }}" class="btn btn--primary">Explore AgriMarket</a>
            </div>
        </article>
    </div>
@endsection
