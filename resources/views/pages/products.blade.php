@extends('layouts.public')

@section('title', $heading.' – AgriMarket')
@section('body_class', 'public--gradient')

@php
    $count = $products->total();
@endphp

@section('content')
    <div class="products-wrap">
        <x-section-heading :title="$heading"
            :subtitle="$count === 0 ? null : number_format($count).' '.\Illuminate\Support\Str::plural('listing', $count).($searching ? ' match your filters' : ' available')"
            :href="$searching ? route('products') : null" />

        @if ($products->isEmpty())
            <x-empty-state icon="search" title="No products found"
                :text="$searching ? 'Try a different search term or clear your filters.' : 'There are no listings yet. Check back soon, or be the first to sell on AgriMarket.'"
                :action="$searching ? 'View All Products' : 'Explore AgriMarket'"
                :href="$searching ? route('products') : route('landing')" />
        @else
            <div class="product-grid">
                @foreach ($products as $product)
                    <x-product-card :listing="$product" />
                @endforeach
            </div>

            <x-pagination :paginator="$products" class="pager--center" />
        @endif

        <x-section-heading title="Popular Categories" />

        <div class="category-grid">
            @foreach ($productCategories as $category)
                <x-category-card :label="$category->name" :image="$category->imageFile()" :href="route('products', ['category' => [$category->slug]])" />
            @endforeach
        </div>
    </div>
@endsection
