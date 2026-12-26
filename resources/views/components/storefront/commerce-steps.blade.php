@props(['step' => 'cart', 'token' => null])
@php
    $steps = [
        ['key' => 'products', 'num' => '01', 'label' => 'Select Products', 'url' => route('storefront.products.index')],
        ['key' => 'cart', 'num' => '02', 'label' => 'Shopping Cart', 'url' => route('storefront.cart')],
        ['key' => 'checkout', 'num' => '03', 'label' => 'Checkout', 'url' => route('storefront.checkout')],
        ['key' => 'confirmation', 'num' => '04', 'label' => 'Order Confirmed', 'url' => $token ? route('storefront.orders.confirmation', ['token' => $token]) : null],
        ['key' => 'track', 'num' => '05', 'label' => 'Order Tracking', 'url' => $token ? route('storefront.orders.track', ['token' => $token]) : route('storefront.orders.track')],
    ];
    $orderIndex = collect($steps)->search(fn ($s) => $s['key'] === $step);
    if ($orderIndex === false) {
        $orderIndex = 1;
    }
@endphp
<nav class="commerce-stepper" aria-label="Purchasing progress">
    <ol class="commerce-stepper-list">
        @foreach ($steps as $idx => $s)
            @php
                $state = $idx < $orderIndex ? 'done' : ($idx === $orderIndex ? 'active' : 'upcoming');
            @endphp
            <li class="commerce-step commerce-step--{{ $state }}" @if($state === 'active') aria-current="step" @endif>
                @if ($s['url'] && ($state === 'done' || $s['key'] === 'track'))
                    <a href="{{ $s['url'] }}" class="commerce-step-link">
                        <span class="commerce-step-num">{{ $state === 'done' ? '✓' : $s['num'] }}</span>
                        <span class="commerce-step-label">{{ $s['label'] }}</span>
                    </a>
                @else
                    <span class="commerce-step-link">
                        <span class="commerce-step-num">{{ $state === 'done' ? '✓' : $s['num'] }}</span>
                        <span class="commerce-step-label">{{ $s['label'] }}</span>
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
