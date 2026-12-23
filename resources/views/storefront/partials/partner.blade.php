<section class="invitation">
    <div class="container-page">
        <div>
            <p class="eyebrow"><x-storefront.liquid-icon name="waves"/> Distribution</p>
            <h2>Bring our range<br>to your <em>region.</em></h2>
            <a href="{{ route('storefront.inquiry') }}" class="pill">Become a distributor <x-storefront.liquid-icon name="out"/></a>
        </div>
        @if(app()->environment('local', 'testing'))
            <img src="{{ asset('liquid/delivery.webp') }}" loading="lazy" width="960" height="640" alt="Illustration of beverage cases on a pallet beside a delivery truck">
        @endif
    </div>
</section>
