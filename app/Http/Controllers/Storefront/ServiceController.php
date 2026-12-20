<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StudioOffer;
use App\Models\StudioSetting;
use App\Settings\GeneralSettings;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index()
    {
        $categories = ServiceCategory::published()->orderBy('sort_order')
            ->with(['services' => fn ($q) => $q->published()->orderBy('sort_order')])
            ->get()
            ->filter(fn ($category) => $category->services->isNotEmpty());

        $copy = StudioSetting::publicCopy();
        $seo = Seo::make($copy['services_seo_title'], $copy['services_seo_description'])
            ->canonical(route('storefront.services.index'))
            ->breadcrumbs([['Home', route('storefront.home')], ['Services', route('storefront.services.index')]])
            ->webpage()
            ->schema([
                '@type' => 'CollectionPage',
                'name' => $copy['services_seo_title'],
                'description' => $copy['services_seo_description'],
                'url' => route('storefront.services.index'),
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => $categories->flatMap->services->values()->map(fn ($service, $index) => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $service->name,
                        'item' => $service->url(),
                    ])->all(),
                ],
            ]);

        return view('storefront.services.index', compact('categories', 'seo'));
    }

    public function show(string $slug, GeneralSettings $store): RedirectResponse|View
    {
        $service = Service::query()->where('slug', $slug)->with('category')->first();
        if ($service?->redirect_to) {
            return redirect($service->redirect_to, 301);
        }
        if (! $service && ($redirect = StudioSetting::contentRedirect('services', $slug))) {
            return redirect($redirect, 301);
        }
        abort_unless($service?->is_published, 404);

        $copy = StudioSetting::publicCopy();
        $schema = [
            '@type' => 'Service',
            'name' => $service->name,
            'description' => $service->summary,
            'provider' => ['@type' => 'Organization', 'name' => $store->brand_name, 'url' => route('storefront.home')],
            'url' => $service->url(),
            'areaServed' => array_values(array_filter(array_map('trim', explode(',', $copy['services_markets'])))),
        ];
        if ($service->is_price_public && $service->starting_price) {
            $schema['offers'] = [
                '@type' => 'Offer',
                'price' => $service->starting_price,
                'priceCurrency' => $service->currency ?: 'USD',
            ];
        }

        $seo = Seo::make($service->seo_title ?: $service->name, $service->seo_description ?: $service->summary)
            ->canonical($service->url())
            ->image($service->imageUrl())
            ->breadcrumbs([
                ['Home', route('storefront.home')],
                ['Services', route('storefront.services.index')],
                [$service->name, $service->url()],
            ])
            ->webpage()
            ->schema($schema);

        if ($service->faqs) {
            $seo->schema([
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn ($faq) => [
                    '@type' => 'Question',
                    'name' => $faq['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']],
                ], $service->faqs),
            ]);
        }

        $hasFoundingOffer = StudioOffer::query()->where('slug', 'founding-client')->where('is_published', true)->has('tiers')->exists();
        $foundingSpots = $hasFoundingOffer ? (int) StudioSetting::query()->value('founding_spots_remaining') : 0;

        return view('storefront.services.show', compact('service', 'seo', 'foundingSpots'));
    }
}
