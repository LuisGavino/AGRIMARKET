@extends('layouts.public')

@section('title', $heading.' – AgriMarket')
@section('body_class', 'public--gradient')

@php
    // Popular categories keep the original design; the product grid below is database-backed.
    $categories = [
        ['label' => 'Fresh Fruit',      'image' => 'fresh-fruit.png'],
        ['label' => 'Fresh Vegetables', 'image' => 'fresh-vegetables.png'],
        ['label' => 'Meat & Fish',      'image' => 'meat-fish.png'],
        ['label' => 'Livestock',        'image' => 'livestock.png'],
        ['label' => 'Seeds',            'image' => 'seeds.png'],
        ['label' => 'Poultry',          'image' => 'poultry.png'],
    ];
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
            @foreach ($categories as $category)
                <x-category-card :label="$category['label']" :image="$category['image']" :href="route('products', ['category' => [\Illuminate\Support\Str::slug($category['label'])]])" />
            @endforeach
        </div>
    </div>
@endsection
