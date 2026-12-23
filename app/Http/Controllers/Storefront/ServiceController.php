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
        $categories = ServiceCategory::published()->orderBy('sort_order')
            ->with(['services' => fn ($q) => $q->published()->orderBy('sort_order')])
            ->get()
            ->filter(fn ($category) => $category->services->isNotEmpty())
            ->values();

        $familyParam = request()->query('family', request()->query('category'));
        $selection = is_string($familyParam) ? $categories->firstWhere('slug', $familyParam) : null;
        $visible = $selection ? $categories->where('id', $selection->id)->values() : $categories;
        $art = app()->environment('local', 'testing') ? require base_path('client/vita-origin/design/chapters.php') : [];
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

        $relatedProducts = Service::published()
            ->with('category')
            ->whereKeyNot($service->id)
            ->orderByRaw('CASE WHEN service_category_id = ? THEN 0 ELSE 1 END', [$service->service_category_id])
            ->orderBy('sort_order')
            ->take(3)
            ->get();

        return view('storefront.services.show', compact('service', 'seo', 'relatedProducts'));
    }
}
