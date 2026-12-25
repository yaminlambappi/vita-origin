<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StudioSetting;
use App\Settings\GeneralSettings;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index()
    {
        $search = trim((string) request()->query('q', ''));
        $sort = (string) request()->query('sort', 'featured');
        $pricingSvc = app(\App\Domain\Sales\PricingResolutionService::class);

        $categories = ServiceCategory::published()->orderBy('sort_order')
            ->with(['services' => function ($q) use ($search) {
                $q->published()->orderBy('sort_order');
                if ($search !== '') {
                    $term = '%' . $search . '%';
                    $q->where(fn ($sub) => $sub->where('name', 'like', $term)->orWhere('summary', 'like', $term)->orWhere('tagline', 'like', $term));
                }
            }])
            ->get()
            ->map(function ($cat) use ($sort, $pricingSvc) {
                if ($sort === 'name') {
                    $cat->setRelation('services', $cat->services->sortBy('name')->values());
                } elseif (in_array($sort, ['price_asc', 'price_desc'], true)) {
                    $sorted = $cat->services->sortBy(
                        fn ($s) => (float) $pricingSvc->resolveItemForService($s)->retail_price,
                        SORT_REGULAR,
                        $sort === 'price_desc'
                    )->values();
                    $cat->setRelation('services', $sorted);
                }

                return $cat;
            })
            ->filter(fn ($category) => $category->services->isNotEmpty())
            ->values();

        $familyParam = request()->query('family', request()->query('category'));
        $selection = is_string($familyParam) ? $categories->firstWhere('slug', $familyParam) : null;
        $visible = $selection ? $categories->where('id', $selection->id)->values() : $categories;
        $art = require base_path('client/vita-origin/design/chapters.php');
        $copy = StudioSetting::publicCopy();
        $seo = Seo::make($copy['services_seo_title'], $copy['services_seo_description'])
            ->canonical(route('storefront.products.index'))
            ->breadcrumbs([['Home', route('storefront.home')], ['Products', route('storefront.products.index')]])
            ->webpage()
            ->schema([
                '@type' => 'CollectionPage',
                'name' => $copy['services_seo_title'],
                'description' => $copy['services_seo_description'],
                'url' => route('storefront.products.index'),
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => $visible->flatMap->services->values()->map(fn ($service, $index) => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $service->name,
                        'item' => $service->url(),
                    ])->all(),
                ],
            ]);

        return view('storefront.services.index', compact('categories', 'selection', 'visible', 'art', 'seo'));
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

        $schema = [
            '@type' => 'Product',
            'name' => $service->name,
            'description' => $service->summary,
            'brand' => ['@type' => 'Brand', 'name' => $store->brand_name],
            'url' => $service->url(),
            'category' => $service->category?->name,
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
                ['Products', route('storefront.products.index')],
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

        $pricingSvc = app(\App\Domain\Sales\PricingResolutionService::class);
        $erpItem = $pricingSvc->resolveItemForService($service);
        $stockInfo = $pricingSvc->availableStockForItem($erpItem);
        $deliveryZones = \Illuminate\Support\Facades\Schema::hasTable('delivery_zones')
            ? \App\Models\DeliveryZone::query()->where('is_active', true)->orderBy('delivery_charge')->get()
            : collect();

        $relatedProducts = Service::published()
            ->with('category')
            ->whereKeyNot($service->id)
            ->orderByRaw('CASE WHEN service_category_id = ? THEN 0 ELSE 1 END', [$service->service_category_id])
            ->orderBy('sort_order')
            ->take(3)
            ->get();

        return view('storefront.services.show', compact('service', 'seo', 'relatedProducts', 'erpItem', 'stockInfo', 'deliveryZones'));
    }
}
