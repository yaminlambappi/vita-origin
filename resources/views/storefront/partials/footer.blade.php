<footer class="shore" data-shore-finale data-active-family="all" aria-label="Closing showcase and site footer">
    <div class="shore-crest" aria-hidden="true">
        <svg class="shore-wave shore-wave--back" viewBox="0 0 1440 160" preserveAspectRatio="none" focusable="false">
            <path d="M0,64 C240,148 510,-18 820,58 C1080,122 1270,18 1440,52 L1440,160 L0,160 Z"/>
        </svg>
        <svg class="shore-wave shore-wave--mid" viewBox="0 0 1440 160" preserveAspectRatio="none" focusable="false">
            <path d="M0,92 C310,18 620,142 940,68 C1180,14 1330,84 1440,64 L1440,160 L0,160 Z"/>
        </svg>
        <svg class="shore-wave shore-wave--front" viewBox="0 0 1440 160" preserveAspectRatio="none" focusable="false">
            <path d="M0,78 C260,136 560,24 880,88 C1140,138 1310,48 1440,72 L1440,160 L0,160 Z"/>
        </svg>
    </div>

    <div class="shore-atmosphere" aria-hidden="true">
        <div class="shore-caustic shore-caustic--water"></div>
        <div class="shore-caustic shore-caustic--electrolyte"></div>
        <div class="shore-caustic shore-caustic--juice"></div>
        <div class="shore-liquid-art shore-liquid-art--water"></div>
        <div class="shore-liquid-art shore-liquid-art--electrolyte"></div>
        <div class="shore-liquid-art shore-liquid-art--juice"></div>
        <div class="shore-light-beam"></div>
    </div>

    <section class="shore-finale" aria-labelledby="shore-finale-heading">
        <div class="container-page">
            <div class="shore-horizon">
                <div class="shore-closing-copy" data-shore-reveal>
                    <p class="eyebrow shore-eyebrow"><x-storefront.liquid-icon name="waves"/> <span>{{ $store->brand_name }} · Pure Refreshment</span></p>
                    <h2 class="shore-headline" id="shore-finale-heading">{!! !empty($studioCopy['footer_headline']) ? e($studioCopy['footer_headline']) : 'Every drop crafted for <em>vitality.</em>' !!}</h2>
                    <p class="shore-lead">{{ !empty($studioCopy['footer_lead']) ? $studioCopy['footer_lead'] : ('Explore our packaged drinking water, electrolyte drinks, and fruit juices — or connect with our commercial team to bring ' . $store->brand_name . ' to your market.') }}</p>

                    <ul class="shore-pillars" aria-label="Production and distribution highlights">
                        <li>
                            <span class="shore-pillar-icon"><x-storefront.liquid-icon name="droplet"/></span>
                            <div>
                                <strong>Three Beverage Families</strong>
                                <span>Still &amp; sparkling water, isotonic electrolytes &amp; orchard juice</span>
                            </div>
                        </li>
                        <li>
                            <span class="shore-pillar-icon"><x-storefront.liquid-icon name="shield"/></span>
                            <div>
                                <strong>Batch &amp; Lot Traceability</strong>
                                <span>Quality-released bottling across retail, hospitality &amp; wholesale</span>
                            </div>
                        </li>
                    </ul>

                    <div class="shore-closing-actions">
                        @if ($hasPublishedServices)
                            <a class="pill shore-pill-primary" href="{{ route('storefront.products.index') }}">Explore products <x-storefront.liquid-icon name="next"/></a>
                        @endif
                        <a class="pill shore-pill-secondary" href="{{ route('storefront.inquiry') }}">Become a distributor <x-storefront.liquid-icon name="out"/></a>
                    </div>
                </div>
                <div class="shore-stage" data-shore-reveal style="--reveal-delay: 120ms">
                    <div class="shore-triptych" data-shore-triptych>
                        <span class="shore-droplet shore-droplet--1" aria-hidden="true"></span>
                        <span class="shore-droplet shore-droplet--2" aria-hidden="true"></span>
                        <span class="shore-droplet shore-droplet--3" aria-hidden="true"></span>
                        <span class="shore-droplet shore-droplet--4" aria-hidden="true"></span>

                        @php($activeFamilies = $publishedFamilySlugs ?? ['water', 'electrolyte', 'juice'])
                        @if(in_array('water', $activeFamilies, true))
                        <a href="{{ route('storefront.products.index', ['family' => 'water']) }}" class="shore-vessel shore-vessel--water" data-finale-vessel="water" aria-label="Explore packaged drinking water">
                            <span class="shore-vessel-halo" aria-hidden="true"></span>
                            <span class="shore-vessel-splash" aria-hidden="true"></span>
                            <img src="{{ asset('liquid/water.webp') }}" alt="Packaged drinking water bottle" loading="lazy" width="360" height="720" class="shore-bottle-img">
                            <span class="shore-vessel-tag"><x-storefront.liquid-icon name="water"/><span>Drinking Water</span></span>
                        </a>
                        @endif

                        @if(in_array('electrolyte', $activeFamilies, true))
                        <a href="{{ route('storefront.products.index', ['family' => 'electrolyte']) }}" class="shore-vessel shore-vessel--electrolyte" data-finale-vessel="electrolyte" aria-label="Explore electrolyte drinks">
                            <span class="shore-vessel-halo" aria-hidden="true"></span>
                            <span class="shore-vessel-splash" aria-hidden="true"></span>
                            <img src="{{ asset('liquid/electrolyte.webp') }}" alt="Electrolyte sports drink bottle" loading="lazy" width="380" height="760" class="shore-bottle-img">
                            <span class="shore-vessel-tag"><x-storefront.liquid-icon name="electrolyte"/><span>Electrolytes</span></span>
                        </a>
                        @endif

                        @if(in_array('juice', $activeFamilies, true))
                        <a href="{{ route('storefront.products.index', ['family' => 'juice']) }}" class="shore-vessel shore-vessel--juice" data-finale-vessel="juice" aria-label="Explore fruit juice range">
                            <span class="shore-vessel-halo" aria-hidden="true"></span>
                            <span class="shore-vessel-splash" aria-hidden="true"></span>
                            <img src="{{ asset('liquid/juice.webp') }}" alt="Pressed fruit juice bottle" loading="lazy" width="360" height="720" class="shore-bottle-img">
                            <span class="shore-vessel-tag"><x-storefront.liquid-icon name="juice"/><span>Fruit Juice</span></span>
                        </a>
                        @endif

                        <div class="shore-plinth" aria-hidden="true">
                            <span class="shore-ripple shore-ripple--outer"></span>
                            <span class="shore-ripple shore-ripple--mid"></span>
                            <span class="shore-ripple shore-ripple--inner"></span>
                        </div>
                    </div>

                    <div class="shore-family-dock" role="group" aria-label="Highlight beverage family">
                        <button type="button" class="shore-family-pill is-active" data-finale-trigger="all" aria-pressed="true"><x-storefront.liquid-icon name="waves"/><span>All Families</span></button>
                        <button type="button" class="shore-family-pill" data-finale-trigger="water" aria-pressed="false"><x-storefront.liquid-icon name="water"/><span>Water</span></button>
                        <button type="button" class="shore-family-pill" data-finale-trigger="electrolyte" aria-pressed="false"><x-storefront.liquid-icon name="electrolyte"/><span>Electrolyte</span></button>
                        <button type="button" class="shore-family-pill" data-finale-trigger="juice" aria-pressed="false"><x-storefront.liquid-icon name="juice"/><span>Juice</span></button>
                    </div>
                </div>
            </div>
        </div>

        <div class="shore-sanctuary-curve" aria-hidden="true">
            <svg viewBox="0 0 1440 84" preserveAspectRatio="none" focusable="false">
                <path d="M0,34 C360,96 720,-18 1080,46 C1260,78 1370,38 1440,22 L1440,84 L0,84 Z"/>
            </svg>
        </div>
    </section>

    <div class="shore-sanctuary">
        <div class="container-page">
            <div class="shore-footer-frame" data-shore-reveal>
                <div class="shore-editorial-grid">
                    <div class="shore-brand-column">
                        <div class="shore-brand">
                            <a class="wordmark shore-wordmark" href="#top"><img src="{{ $logoUrl ?? asset('img/logo.svg') }}" alt="" width="28" height="34"><span>{{ $store->brand_name }}</span></a>
                            <p class="shore-tagline">{{ $store->tagline ?: 'Packaged drinking water, electrolyte drinks, and fruit juice.' }}</p>
                        </div>

                    <div class="shore-desk-meta" aria-label="Commercial and distribution desk">
                        <div class="shore-meta-item">
                            <span class="shore-meta-label">Commercial Supply</span>
                            <span class="shore-meta-value">Retail · Wholesale · HoReCa Distribution</span>
                        </div>
                        @if (! empty($store->contact_email) || ! empty($store->phone) || ! empty($store->address) || ! empty($store->support_hours))
                            <div class="shore-meta-contacts">
                                @if (! empty($store->contact_email))
                                    <a href="mailto:{{ $store->contact_email }}" class="shore-contact-pill">{{ $store->contact_email }}</a>
                                @endif
                                @if (! empty($store->phone))
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $store->phone) }}" class="shore-contact-pill">{{ $store->phone }}</a>
                                @endif
                                @if (! empty($store->address))
                                    <span class="shore-contact-note">{{ $store->address }}</span>
                                @endif
                                @if (! empty($store->support_hours))
                                    <span class="shore-contact-note">{{ $store->support_hours }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <nav class="shore-nav-architecture" aria-label="Footer">
                    <div class="shore-nav-group">
                        <span class="shore-nav-heading">01 · Beverage Range</span>
                        <div class="shore-nav-links">
                            @if ($hasPublishedServices)
                                <a href="{{ route('storefront.products.index') }}">All products</a>
                                <a href="{{ route('storefront.products.index', ['family' => 'water']) }}">Drinking water</a>
                                <a href="{{ route('storefront.products.index', ['family' => 'electrolyte']) }}">Electrolyte drinks</a>
                                <a href="{{ route('storefront.products.index', ['family' => 'juice']) }}">Fruit juice</a>
                            @endif
                        </div>
                    </div>

                    <div class="shore-nav-group">
                        <span class="shore-nav-heading">02 · Trade &amp; Supply</span>
                        <div class="shore-nav-links">
                            <a href="{{ route('storefront.inquiry') }}">Distributor enquiry</a>
                            @if ($hasPublishedOffers)<a href="{{ route('storefront.offers.index') }}">Partnerships</a>@endif
                            <a href="{{ route('storefront.contact', ['type' => 'sales']) }}">Wholesale desk</a>
                            <a href="{{ route('storefront.contact') }}">Contact</a>
                        </div>
                    </div>

                    <div class="shore-nav-group">
                        <span class="shore-nav-heading">03 · House &amp; Quality</span>
                        <div class="shore-nav-links">
                            @if (in_array('about', $publishedPages, true))<a href="{{ url('/about') }}">About us</a>@endif
                            @if ($navHasPosts)<a href="{{ route('storefront.blog.index') }}">Journal</a>@endif
                            @if ($hasPublishedFaqs)<a href="{{ route('storefront.faq') }}">FAQ</a>@endif
                        </div>
                    </div>
                </nav>
                <div class="shore-dispatch-column">
                    @if ($integrations->newsletter_enabled)
                        <div id="newsletter" class="shore-newsletter-card">
                            <div class="shore-newsletter-header">
                                <span class="shore-nav-heading"><x-storefront.liquid-icon name="waves"/> Trade &amp; Range Dispatch</span>
                                <h3 class="shore-newsletter-title">{{ $integrations->newsletter_title ?: 'Seasonal Bottling & Range Updates' }}</h3>
                                <p class="shore-newsletter-copy">{{ $integrations->newsletter_body ?: 'Receive seasonal harvest notes, new pack format releases, and regional distribution availability.' }}</p>
                            </div>
                            @include('storefront.partials.newsletter-form',['source'=>'footer','compact'=>true,'hideHeading'=>true])
                        </div>
                    @else
                        <div class="shore-newsletter-card shore-newsletter-card--direct">
                            <span class="shore-nav-heading"><x-storefront.liquid-icon name="truck"/> Direct Trade Desk</span>
                            <h3 class="shore-newsletter-title">Ready to stock {{ $store->brand_name }}?</h3>
                            <p class="shore-newsletter-copy">Request pack specifications, pallet configurations, and regional wholesale terms from our commercial team.</p>
                            <a class="pill shore-pill-secondary" href="{{ route('storefront.inquiry') }}">Request trade terms <x-storefront.liquid-icon name="out"/></a>
                        </div>
                    @endif
                </div>
            </div>

            <div class="shore-lower-bar">
                <div class="shore-watermark-row" aria-hidden="true">
                    <span class="shore-watermark-text">{{ $store->brand_name }}</span>
                    <span class="shore-watermark-sep">·</span>
                    <span class="shore-watermark-sub">Water · Electrolytes · Fruit Juice</span>
                </div>

                <div class="legal"><span>© {{ date('Y') }} {{ $store->brand_name }}</span>
                    @foreach(collect($footerPages)->flatten(1)->unique('url') as $link)<a href="{{ $link['url'] }}">{{ $link['title'] }}</a>@endforeach
                    @foreach($store->social_links ?? [] as $network => $url)
                        @if(is_string($url) && str_starts_with($url, 'https://'))<a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ Str::headline($network) }}</a>@endif
                    @endforeach
                    <a href="#top" class="shore-surface-return" data-surface-return aria-label="Return to top of page">
                        <span>Back to surface</span>
                        <span class="shore-surface-orb" aria-hidden="true">↑</span>
                    </a>
                </div>
            </div>
            </div>
        </div>
    </div>
</footer>
