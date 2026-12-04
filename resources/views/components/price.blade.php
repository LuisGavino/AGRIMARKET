{{-- Standard price display: <x-price :amount="$listing->price" /> renders ₱1,200.00 --}}
@props(['amount'])
<span {{ $attributes->merge(['class' => 'price']) }}>{{ \App\Support\Format::money($amount) }}</span>
