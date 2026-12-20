<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Storefront\Concerns\BuildsCatalogQuery;
use App\Models\Category;
use App\Models\DailyStat;
use App\Models\Product;
use App\Models\Tag;
use App\Services\Commerce\CheckoutUrl;
use App\Services\Commerce\DiscountService;
use App\Support\Markdown;
use App\Support\Seo;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use BuildsCatalogQuery;

    public function index(Request $request)
    {
        $query = $this->catalogQuery($request);

        $category = $request->filled('category') ? Category::active()->where('slug', $request->input('category'))->first() : null;
        if ($category) {
            $query->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $category->descendantIds()));
        }

        $tag = $request->filled('tag') ? Tag::where('slug', $request->input('tag'))->first() : null;
        if ($tag) {
            $query->whereHas('tags', fn ($q) => $q->whereKey($tag->id));
        }

        $sort = $this->applySort($query, $request);
        $products = $query->paginate(12)->withQueryString();
        $term = trim($request->string('q')->limit(100)->toString());

        $suggestions = $products->isEmpty()
            ? Product::published()->with(['media', 'categories:id,name,slug'])->orderByDesc('is_featured')->latest('published_at')->limit(3)->get()
            : collect();

        $title = $term !== '' ? "Search results for “{$term}”" : ($category->name ?? ($tag ? "Tagged “{$tag->name}”" : 'All products'));

        $seo = Seo::make($term !== '' ? "Search: {$term}" : ($category ? ($category->meta_title ?: $category->name) : 'Products'), $category?->meta_description ?: $category?->description ?: 'Browse premium templates, starter kits, SaaS boilerplates and business systems from Vita-Origin.')
            ->canonical($category ? $category->url() : route('storefront.products.index'))
            ->noindex($term !== '' || $request->hasAny(['sort', 'tag']) || $products->currentPage() > 1)
            ->breadcrumbs([['Home', route('storefront.home')], ['Products', route('storefront.products.index')]]);

        return view('storefront.products.index', [
            'products' => $products,
            'suggestions' => $suggestions,
            'categories' => Category::active()->whereNull('parent_id')->ordered()->get(['id', 'name', 'slug']),
            'tags' => Tag::whereHas('products', Product::publishedConstraint())->withCount(['products' => Product::publishedConstraint()])->orderByDesc('products_count')->limit(15)->get(),
            'activeCategory' => $category,
            'activeTag' => $tag,
            'sorts' => $this->sorts,
            'sort' => $sort,
            'term' => $term,
            'title' => $title,
            'seo' => $seo,
        ]);
    }

    public function show(Request $request, string $slug, DiscountService $discounts)
    {
        $product = Product::query()->where('slug', $slug)->with([
            'categories:id,name,slug',
            'tags:id,name,slug',
            'media',
            'versions' => fn ($q) => $q->limit(5),
            'related' => fn ($q) => $q->published()->with(['media', 'categories:id,name,slug']),
            'bundles' => fn ($q) => $q->published()->with(['media', 'products' => fn ($p) => $p->published()->with('media')]),
        ])->firstOrFail();

        $preview = ! $product->isPublished();
        abort_if($preview && ! auth('web')->check(), 404);

        if (! $preview && ! auth('web')->check() && ! $this->isBot($request)) {
            DailyStat::record($product, 'views');
        }

        $pricing = $discounts->evaluate($request->string('code')->limit(50)->toString(), $product);
        $gallery = $product->getMedia('gallery');
        $cover = $product->getFirstMedia('cover');
        $ogImage = $product->getFirstMediaUrl('og', 'og') ?: ($cover && $cover->hasGeneratedConversion('og') ? $cover->getUrl('og') : $cover?->getUrl());

        $seo = Seo::make($product->seoTitle(), $product->seoDescription() ?: Markdown::plain($product->description))
            ->canonical($product->url())
            ->image($ogImage ?: null)
            ->type('product')
            ->noindex($preview || $request->has('code'))
            ->breadcrumbs(array_values(array_filter([
                ['Home', route('storefront.home')],
                ['Products', route('storefront.products.index')],
                $product->categories->first() ? [$product->categories->first()->name, $product->categories->first()->url()] : null,
                [$product->name, $product->url()],
            ])))
            ->schema(array_filter([
                '@type' => 'Product',
                'name' => $product->name,
                'description' => Markdown::plain($product->short_description ?: $product->description, 500) ?: null,
                'image' => array_values(array_filter([$cover?->getUrl(), ...$gallery->map->getUrl()->all()])) ?: null,
                'url' => $product->url(),
                'sku' => 'LL-' . $product->id,
                'brand' => ['@type' => 'Brand', 'name' => config('app.name')],
                'category' => $product->categories->first()?->name,
                'offers' => $product->isPurchasable() ? array_filter([
                    '@type' => 'Offer',
                    'price' => number_format($product->effectivePriceCents() / 100, 2, '.', ''),
                    'priceCurrency' => store_currency(),
                    'availability' => 'https://schema.org/InStock',
                    'url' => $product->url(),
                    'priceValidUntil' => $product->isOnSale() ? $product->sale_ends_at?->toDateString() : null,
                ]) : null,
            ]));

        if (! empty($product->faqs)) {
            $seo->schema([
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn ($faq) => [
                    '@type' => 'Question',
                    'name' => $faq['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => Markdown::plain($faq['answer'], 1000)],
                ], $product->faqs),
            ]);
        }

        return view('storefront.products.show', [
            'product' => $product,
            'gallery' => $gallery,
            'cover' => $cover,
            'pricing' => $pricing,
            'checkoutUrl' => $product->isPurchasable() ? route('storefront.checkout.product', array_filter(['slug' => $product->slug, 'code' => $pricing['discount']?->code])) : null,
            'preview' => $preview,
            'seo' => $seo,
            'gumroadPermalink' => CheckoutUrl::permalink($product->gumroad_url),
        ]);
    }

    private function isBot(Request $request): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|headless|lighthouse/i', (string) $request->userAgent());
    }
}
