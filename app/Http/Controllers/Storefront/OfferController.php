<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\StudioOffer;
use App\Models\StudioSetting;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\DemoGallery;
use App\Support\OfferCatalog;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OfferController extends Controller
{
    public function index(): View
    {
        $copy = StudioSetting::publicCopy();
        $offerCatalog = collect(OfferCatalog::pages());
        $seo = Seo::make($copy['offers_seo_title'], $copy['offers_seo_description'])
            ->canonical(route('storefront.offers.index'))
            ->breadcrumbs([['Home', route('storefront.home')], ['Offers', route('storefront.offers.index')]])
            ->webpage()
            ->schema([
                '@type' => 'CollectionPage',
                'name' => $copy['offers_seo_title'],
                'description' => $copy['offers_seo_description'],
                'url' => route('storefront.offers.index'),
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => $offerCatalog->values()->map(fn ($offer, $index) => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $offer['title'],
                        'item' => route('storefront.offers.show', $offer['slug']),
                    ])->all(),
                ],
            ]);
        $foundingSpots = (int) StudioSetting::query()->value('founding_spots_remaining');

        return view('storefront.offers.index', compact('seo', 'foundingSpots', 'offerCatalog'));
    }

    public function show(string $slug, SeoSettings $seoSettings, GeneralSettings $store): View|RedirectResponse
    {
        $legacy = StudioOffer::query()->where('slug', $slug)->first();
        if ($legacy?->redirect_to && ! $legacy->is_published) {
            return redirect($legacy->redirect_to, 301);
        }

        $offer = OfferCatalog::pages()[$slug] ?? null;
        if ($offer === null && ! $legacy && ($redirect = StudioSetting::contentRedirect('offers', $slug))) {
            return redirect($redirect, 301);
        }
        abort_if($offer === null, 404);

        $packages = $offer['tiers'];
        $url = route('storefront.offers.show', $slug);
        $seo = Seo::make($offer['title'], $offer['summary'])
            ->canonical($url)
            ->image(str_starts_with($offer['media_type'] ?? '', 'image/') ? $offer['media_url'] : ($seoSettings->og_image_path ? null : $offer['poster_url']))
            ->breadcrumbs([['Home', route('storefront.home')], ['Offers', route('storefront.offers.index')], [$offer['title'], $url]])
            ->webpage()
            ->schema([
                '@type' => 'Service',
                'name' => $offer['title'],
                'description' => $offer['summary'],
                'provider' => ['@type' => 'Organization', 'name' => $store->brand_name, 'url' => route('storefront.home')],
                'url' => $url,
                'offers' => collect($packages)->map(fn (array $package, string $key) => [
                    '@type' => 'Offer',
                    'name' => OfferCatalog::name($package),
                    'price' => $package['price'],
                    'priceCurrency' => 'USD',
                    'description' => OfferCatalog::price($package),
                    'url' => route('storefront.inquiry', ['offer' => $key]),
                ])->values()->all(),
            ]);

        if (str_contains($slug, 'chatbot') || str_contains(strtolower((string) ($offer['title'] ?? '')), 'chatbot')) {
            $seo->schema([
                '@type' => 'SoftwareApplication',
                'name' => $offer['title'],
                'description' => $offer['summary'],
                'applicationCategory' => 'BusinessApplication',
                'operatingSystem' => 'Web',
                'url' => $url,
                'offers' => collect($packages)->map(fn (array $package) => [
                    '@type' => 'Offer',
                    'price' => $package['price'],
                    'priceCurrency' => 'USD',
                ])->values()->all(),
            ]);
        }

        $clips = array_filter(DemoGallery::clips(), fn ($clip) => isset($clip['offer'])
            ? $clip['offer'] === $slug
            : ($clip['category'] ?? null) === $offer['demo_category']);

        $paymentUrl = config('offers.payment_instructions_url');
        if (! is_string($paymentUrl) || ! filter_var($paymentUrl, FILTER_VALIDATE_URL)
            || ! in_array(parse_url($paymentUrl, PHP_URL_SCHEME), ['https', 'http'], true)) {
            $paymentUrl = null;
        }

        return view('storefront.offers.show', compact('offer', 'packages', 'seo', 'slug', 'paymentUrl', 'clips'));
    }
}
