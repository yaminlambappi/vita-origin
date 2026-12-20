<x-mail::message>
@if ($event === 'new')
# New order received
@else
# Order status changed
@endif

<x-mail::table>
| | |
|:--|:--|
| Reference | {{ $order->reference }} |
| Product | {{ $order->product_name }} |
| Customer | {{ $order->customer->email }} |
| Amount | {{ $order->formattedAmount() }} |
| Status | {{ \App\Models\Order::STATUSES[$order->status] ?? $order->status }}@if ($previousStatus) (was {{ \App\Models\Order::STATUSES[$previousStatus] ?? $previousStatus }})@endif |
| Gumroad sale | {{ $order->gumroad_sale_id }} |
| Verification | {{ $order->verification }} |
@if ($order->is_test)
| Test purchase | Yes |
@endif
</x-mail::table>

@if ($order->needs_attention)
**Action needed:** this Gumroad product is not mapped to a Vita-Origin product, so the customer cannot access downloads in their Vita-Origin library yet. Map the product and link the order in the admin panel.
@endif

<x-mail::button :url="route('orders.show', $order)">
View order
</x-mail::button>
</x-mail::message>
