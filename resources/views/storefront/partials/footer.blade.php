@php
    $legal = collect($footerPages['legal'] ?? []);
    $policies = $legal->filter(fn ($item) => in_array(basename($item['url']), ['privacy-policy', 'terms'], true));
    $otherPolicies = $legal->diffKeys($policies);
    $socials = array_filter($store->social_links, fn ($url) => filter_var($url, FILTER_VALIDATE_URL)
        && in_array(parse_url($url, PHP_URL_SCHEME), ['https', 'http'], true));
    $brandLine = explode(' ', $studioCopy['brand_line'], 2);
@endphp
<footer class="studio-footer reference-footer mt-auto" data-palette="daylight">
    <div class="reference-footer-inner" data-palette="ink">
        <canvas class="chapter-contours" data-contour="Vita-Origin footer" data-contour-levels="-0.55 0 0.55" data-contour-period="550" aria-hidden="true"></canvas>
        <div class="reference-footer-title">
            <span class="footer-initials" aria-hidden="true">{{ $studioInitials }}</span>
            <h2>
                {{ $brandLine[0] }} @isset($brandLine[1])<em>{{ $brandLine[1] }}</em>@endisset
            </h2>
        </div>
        <div class="reference-footer-content">
            <nav class="reference-footer-nav" aria-label="Footer pages">
                <p>Pages</p>
                @foreach ($footerLinks as $link)
                    <a @class(['footer-offers' => $link['path'] === 'offers']) href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                @endforeach
            </nav>
            <div class="reference-footer-art">
                <x-storefront.thread-study />
                <a class="catalog-button" href="{{ route('storefront.contact') }}">{{ $studioCopy['footer_invitation'] }} <span aria-hidden="true">↗</span></a>
            </div>
            <nav class="reference-footer-nav reference-footer-studio" aria-label="{{ $socials ? 'Company and social links' : 'Company links' }}">
                <p>{{ $socials ? 'Follow on' : 'Company' }}</p>
                @foreach ($socials as $network => $url)
                    <a href="{{ $url }}">{{ ucfirst(str_replace(['_', '-'], ' ', $network)) }}</a>
                @endforeach
                @if ($hasPublishedFaqs)<a href="{{ route('storefront.faq') }}">FAQ</a>@endif
                @if(in_array('support', $publishedPages,true))<a href="{{ url('/support') }}">Support</a>@endif
                @if($navHasPosts)<a href="{{ route('storefront.blog.index') }}">Insights</a>@endif
                @if($integrations->newsletter_enabled)
                    <details id="newsletter" @if(session('newsletter_status') || $errors->has('email') && old('source') === 'footer') open @endif>
                        <summary>Newsletter</summary>
                        @include('storefront.partials.newsletter-form',['source'=>'footer','compact'=>true,'hideHeading'=>true])
                    </details>
                @endif
            </nav>
        </div>
    </div>
    <div class="reference-footer-legal">
        <span>&copy; {{ date('Y') }} {{ $store->brand_name }}</span>
        @if ($legal->isNotEmpty())
            <nav aria-label="Legal">
                @foreach ($policies as $policy)
                    <a href="{{ $policy['url'] }}">{{ $policy['title'] }}</a>
                @endforeach
                @if ($otherPolicies->isNotEmpty())
                    <details><summary>Legal</summary><ul>@foreach ($otherPolicies as $item)<li><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></li>@endforeach</ul></details>
                @endif
            </nav>
        @endif
    </div>
</footer>
