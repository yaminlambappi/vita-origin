@php
    $gtm = $integrations->gtm_container_id ?: null;
    $ga4 = $integrations->ga4_measurement_id ?: null;
    $plausible = $integrations->plausible_domain ?: null;
    $requireConsent = (bool) ($integrations->analytics_require_consent ?? false);
@endphp
@if (app()->isProduction() && ($gtm || $ga4 || $plausible))
    <script>
        window.dataLayer = window.dataLayer || [];
        window.__vitaOriginGtm = @json((bool) $gtm);
        function gtag(){dataLayer.push(arguments);}
        gtag('consent', 'default', {
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            analytics_storage: @json($requireConsent ? 'denied' : 'granted'),
            wait_for_update: {{ $requireConsent ? 500 : 0 }}
        });
        window.vitaOriginGrantAnalyticsConsent = function () {
            gtag('consent', 'update', { analytics_storage: 'granted' });
            window.dispatchEvent(new CustomEvent('vita-origin:consent-granted'));
        };
    </script>
    @if ($gtm)
        {{-- Prefer GTM when configured; load GA4 inside the container to avoid duplicate page_view. --}}
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@json($gtm));</script>
    @elseif ($ga4)
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga4 }}"></script>
        <script>
            gtag('js', new Date());
            gtag('config', @json($ga4), {
                anonymize_ip: true,
                send_page_view: true,
                allow_google_signals: false,
                allow_ad_personalization_signals: false
            });
        </script>
    @endif
    @if ($plausible)
        @if ($requireConsent)
            <script>
                (function () {
                    var loaded = false;
                    function loadPlausible() {
                        if (loaded) return;
                        loaded = true;
                        var s = document.createElement('script');
                        s.defer = true;
                        s.setAttribute('data-domain', @json($plausible));
                        s.src = 'https://plausible.io/js/script.outbound-links.js';
                        document.head.appendChild(s);
                    }
                    window.addEventListener('vita-origin:consent-granted', loadPlausible);
                })();
            </script>
        @else
            <script defer data-domain="{{ $plausible }}" src="https://plausible.io/js/script.outbound-links.js"></script>
        @endif
    @endif
@endif
