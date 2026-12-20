<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\PortfolioProfile;
use App\Models\ServiceCategory;
use App\Models\StudioSetting;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\DemoGallery;
use App\Support\OfferCatalog;
use App\Support\Seo;

class HomeController extends Controller
{
    public function index(SeoSettings $seoSettings, GeneralSettings $store)
    {
        $studio = StudioSetting::publicSettings();
        $profile = PortfolioProfile::query()->where('is_published', true)->first();
        $bookingQuestions = Faq::published()->where('group', 'booking')->ordered()->limit(5)->get();
        $serviceCategories = ServiceCategory::published()->orderBy('sort_order')
            ->with(['services' => fn ($query) => $query->published()->orderBy('sort_order')])
            ->get()
            ->filter(fn ($category) => $category->services->isNotEmpty());
        $offers = OfferCatalog::pages();
        $startingPrice = collect(array_merge(...array_column($offers, 'tiers')))
            ->filter(fn (array $package) => (int) ($package['price'] ?? 0) > 0)
            ->min('price');
        $foundingSpots = (int) $studio?->founding_spots_remaining;
        $clips = DemoGallery::clips();

        $logo = Seo::organizationLogoUrl($store->logoUrl());
        $seo = Seo::make($studio?->seo_title, $studio?->seo_description ?: $seoSettings->default_description)
            ->canonical(route('storefront.home'))
            ->image($seoSettings->og_image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($seoSettings->og_image_path) : null)
            ->breadcrumbs([['Home', route('storefront.home')]])
            ->webpage()
            ->schema(array_filter([
                '@type' => 'Organization',
                'name' => $store->brand_name,
                'description' => $studio?->intro,
                'url' => route('storefront.home'),
                'logo' => $logo ? ['@type' => 'ImageObject', 'url' => $logo] : null,
                'email' => $profile?->email ?: $store->contact_email,
                'telephone' => $store->phone,
                'address' => $store->address ? ['@type' => 'PostalAddress', 'streetAddress' => $store->address] : null,
                'sameAs' => array_values(array_filter(array_merge(
                    array_values($store->social_links ?: []),
                    array_column($profile->social_links ?? [], 'url'),
                ))) ?: null,
            ]))
            ->schema([
                '@type' => 'WebSite',
                'name' => $store->brand_name,
                'url' => route('storefront.home'),
                'publisher' => ['@type' => 'Organization', 'name' => $store->brand_name, 'url' => route('storefront.home')],
            ]);

        return view('storefront.home', compact('studio', 'profile', 'clips', 'seo', 'offers', 'startingPrice', 'bookingQuestions', 'serviceCategories', 'foundingSpots'));
    }
}
