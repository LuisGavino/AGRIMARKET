@extends('layouts.public')

@section('title', 'AgriMarket Hub')

@section('content')
    <section class="hero">
        <img src="{{ asset('images/landing-sparkle.svg') }}" alt="" class="hero__spark">

        <div class="hero__content">
            <p class="hero__eyebrow">Welcome to Agricultural Products Rural Entrepreneurship Management System.</p>
            <h1 class="hero__title">Agrimarket Hub</h1>
            <p class="hero__lead">Empowering Rural Dreams, Nurturing Agricultural Growth – AgriMarket Hub cultivates prosperity from the roots up.</p>

            <div class="hero__actions">
                <a href="{{ route('products') }}" class="btn btn--primary btn--lg">Browse Products <x-icon name="arrow-right" :size="18" /></a>
                @guest
                    <a href="{{ route('signup') }}" class="btn btn--light btn--lg">Sign Up / Start Selling</a>
                @else
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="btn btn--light btn--lg">Go to Admin Dashboard</a>
                    @else
                        <a href="{{ route('seller.choose-type') }}" class="btn btn--light btn--lg">Start Selling</a>
                    @endif
                @endguest
            </div>
            @guest
                <p class="hero__note">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
            @endguest
        </div>
    </section>
@endsection
