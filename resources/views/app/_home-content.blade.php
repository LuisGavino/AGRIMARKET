
<div class="app-content">
    <x-section-heading title="Popular Categories" :href="route('products')" />
    <div class="category-grid">
        @foreach ($productCategories as $category)
            <x-category-card :label="$category->name" :image="$category->imageFile()" :href="route('products', ['category' => [$category->slug]])" />
        @endforeach
    </div>

    <x-section-heading title="Service Provider Category" />
    <div class="category-grid">
        @foreach ($serviceCategories as $category)
            <x-category-card :label="$category->name" :image="$category->imageFile()" :href="route('products', ['category' => [$category->slug]])" />
        @endforeach
    </div>
</div>
