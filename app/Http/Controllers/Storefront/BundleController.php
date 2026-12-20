<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\DailyStat;
use App\Services\Commerce\DiscountService;
use App\Support\Markdown;
use App\Support\Seo;
use Illuminate\Http\Request;

class BundleController extends Controller
{
    public function index()
    {
        $bundles = Bundle::published()
            ->with(['media', 'products' => fn ($q) => $q->published()->with('media')])
            ->orderByDesc('is_featured')->orderBy('sort_order')->latest('published_at')
            ->get();

        $seo = Seo::make('Bundles', 'Save on Vita-Origin products by buying them together in a bundle.')
            ->canonical(route('storefront.bundles.index'))
            ->breadcrumbs([['Home', route('storefront.home')], ['Bundles', route('storefront.bundles.index')]]);

        return view('storefront.bundles.index', compact('bundles', 'seo'));
    }

    public function show(Request $request, string $slug, DiscountService $discounts)
    {
        $bundle = Bundle::where('slug', $slug)
            ->with(['media', 'products' => fn ($q) => $q->published()->with(['media', 'categories:id,name,slug'])])
            ->firstOrFail();

        $preview = ! $bundle->isPublished();
        abort_if($preview && ! auth('web')->check(), 404);

        if (! $preview && ! auth('web')->check()) {
            DailyStat::record($bundle, 'views');
        }

        $pricing = $discounts->evaluate($request->string('code')->limit(50)->toString(), $bundle);
        $image = $bundle->getFirstMedia('image');

        $seo = Seo::make($bundle->meta_title ?: $bundle->name, $bundle->meta_description ?: ($bundle->tagline ?: Markdown::plain($bundle->description)))
            ->canonical($bundle->url())
            ->image($image ? ($image->hasGeneratedConversion('og') ? $image->getUrl('og') : $image->getUrl()) : null)
            ->type('product')
            ->noindex($preview || $request->has('code'))
            ->breadcrumbs([['Home', route('storefront.home')], ['Bundles', route('storefront.bundles.index')], [$bundle->name, $bundle->url()]])
            ->schema(array_filter([
                '@type' => 'Product',
                'name' => $bundle->name,
                'description' => $bundle->tagline ?: Markdown::plain($bundle->description, 500) ?: null,
                'image' => $image?->getUrl(),
                'url' => $bundle->url(),
                'sku' => 'LLB-' . $bundle->id,
                'brand' => ['@type' => 'Brand', 'name' => config('app.name')],
                'offers' => $bundle->isPurchasable() ? [
                    '@type' => 'Offer',
                    'price' => number_format($bundle->price_cents / 100, 2, '.', ''),
                    'priceCurrency' => store_currency(),
                    'availability' => 'https://schema.org/InStock',
                    'url' => $bundle->url(),
                ] : null,
            ]));

        return view('storefront.bundles.show', [
            'bundle' => $bundle,
            'pricing' => $pricing,
            'checkoutUrl' => $bundle->isPurchasable() ? route('storefront.checkout.bundle', array_filter(['slug' => $bundle->slug, 'code' => $pricing['discount']?->code])) : null,
            'preview' => $preview,
            'seo' => $seo,
        ]);
    }
}
