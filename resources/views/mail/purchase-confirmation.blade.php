<x-mail::message>
# Thank you for your purchase

Hi {{ $order->customer->displayName() }},

Your payment has been confirmed by Gumroad and your order is complete.

<x-mail::table>
| Order | {{ $order->reference }} |
|:--|:--|
| Product | {{ $order->product_name }} |
| Amount | {{ $order->formattedAmount() }} |
| Date | {{ $order->purchased_at->format('j M Y') }} |
</x-mail::table>

Gumroad has emailed your receipt and download access separately. Your files, documentation and license details are also available in your {{ config('app.name') }} library:

<x-mail::button :url="$libraryUrl">
Open my library
</x-mail::button>

This sign-in link works once and expires in 72 hours. You can request a new link at any time from {{ route('storefront.account.login') }}.

@php
    $products = $order->items->flatMap(fn ($item) => $item->product ? [$item->product] : ($item->bundle?->products ?? []))->unique('id');
@endphp
@if ($products->filter(fn ($product) => filled($product->documentation_url))->isNotEmpty())
**Documentation**

@foreach ($products as $product)
@if (filled($product->documentation_url))
- [{{ $product->name }}]({{ $product->documentation_url }})
@endif
@endforeach
@endif

Need help? Reply to this email or use [our contact form]({{ route('storefront.contact', ['type' => 'support']) }}) and include your order reference.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
