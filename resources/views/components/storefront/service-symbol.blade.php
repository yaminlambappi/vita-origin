{{-- Alias kept for Blade call sites; beverage symbols live in product-symbol. --}}
@props(['category' => 'water'])
<x-storefront.product-symbol :category="$category" {{ $attributes }} />
