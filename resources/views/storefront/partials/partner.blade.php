<section class="invitation" id="partnerships" aria-labelledby="partner-heading">
    <div class="invitation-wave" aria-hidden="true"></div>
    <div class="container-page invitation-stage">
        <div class="invitation-copy" data-reveal>
            <p class="eyebrow"><x-storefront.liquid-icon name="truck"/> Distribution &amp; Business Partnerships</p>
            <h2 id="partner-heading">Bring our range<br>to your <em>region.</em></h2>
            <p class="lead">Partner with {{ $store->brand_name }} for regional wholesale, supermarket retail, and hospitality beverage supply. Every shipment is lot-traced and released by quality assurance before dispatch.</p>
            <div class="partner-channels" role="list" aria-label="Partnership channels">
                <div class="partner-channel" role="listitem">
                    <span class="partner-channel-icon"><x-storefront.liquid-icon name="truck"/></span>
                    <div>
                        <strong>Regional Distributors</strong>
                        <p>Territory supply, palletized freight &amp; scheduled replenishment</p>
                    </div>
                </div>
                <div class="partner-channel" role="listitem">
                    <span class="partner-channel-icon"><x-storefront.liquid-icon name="globe"/></span>
                    <div>
                        <strong>Retail &amp; Modern Trade</strong>
                        <p>Shelf-ready cases across water, electrolyte &amp; fruit juice families</p>
                    </div>
                </div>
                <div class="partner-channel" role="listitem">
                    <span class="partner-channel-icon"><x-storefront.liquid-icon name="shield"/></span>
                    <div>
                        <strong>HoReCa &amp; Commercial</strong>
                        <p>Hospitality, cafés, gyms, workplaces &amp; institutional accounts</p>
                    </div>
                </div>
            </div>
            <div class="hero-actions">
                <a href="{{ route('storefront.inquiry') }}" class="pill">Become a distributor <x-storefront.liquid-icon name="out"/></a>
                <a href="{{ route('storefront.contact', ['type' => 'sales']) }}" class="pill pill-ghost">Commercial enquiry <x-storefront.liquid-icon name="next"/></a>
            </div>
        </div>
        <div class="invitation-visual" data-reveal>
            @if(app()->environment('local', 'testing'))
                <div class="invitation-art-frame">
                    <img src="{{ asset('liquid/delivery.webp') }}" loading="lazy" width="960" height="640" alt="Illustration of beverage cases on a pallet beside a delivery truck">
                </div>
            @else
                <div class="invitation-art-frame invitation-art-symbolic" aria-hidden="true">
                    <div class="symbolic-orb"></div>
                    <x-storefront.liquid-icon name="truck" />
                </div>
            @endif
        </div>
    </div>
</section>
