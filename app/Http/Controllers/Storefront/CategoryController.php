<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Storefront\Concerns\BuildsCatalogQuery;
use App\Models\Category;
use App\Support\Seo;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use BuildsCatalogQuery;

    public function show(Request $request, string $slug)
    {
        $category = Category::active()->where('slug', $slug)->with(['parent', 'children' => fn ($q) => $q->active(), 'media'])->firstOrFail();

        $query = $this->catalogQuery($request)->whereHas('categories', fn ($q) => $q->whereIn('categories.id', $category->descendantIds()));
        $sort = $this->applySort($query, $request);
        $products = $query->paginate(12)->withQueryString();

        $seo = Seo::make($category->meta_title ?: $category->name, $category->meta_description ?: ($category->description ?: "Browse {$category->name} from Vita-Origin."))
            ->canonical($category->url())
            ->image($category->imageUrl())
            ->noindex($request->hasAny(['sort', 'q']) || $products->currentPage() > 1)
            ->breadcrumbs(array_values(array_filter([
                ['Home', route('storefront.home')],
                ['Products', route('storefront.products.index')],
                $category->parent ? [$category->parent->name, $category->parent->url()] : null,
                [$category->name, $category->url()],
            ])));

        return view('storefront.categories.show', [
            'category' => $category,
            'products' => $products,
            'sorts' => $this->sorts,
            'sort' => $sort,
            'seo' => $seo,
        ]);
    }
}
