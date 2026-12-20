<?php

namespace App\Http\Controllers\Storefront\Concerns;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait BuildsCatalogQuery
{
    protected array $sorts = [
        'relevance' => 'Relevance',
        'popular' => 'Most popular',
        'newest' => 'Newest',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ];

    protected function catalogQuery(Request $request): Builder
    {
        return Product::query()
            ->published()
            ->with(['media', 'categories:id,name,slug'])
            ->search($request->string('q')->limit(100)->toString());
    }

    protected function applySort(Builder $query, Request $request): string
    {
        $sort = array_key_exists((string) $request->input('sort'), $this->sorts) ? $request->input('sort') : 'relevance';
        $term = trim($request->string('q')->limit(100)->toString());

        match ($sort) {
            'popular' => $query->withCount(['orderItems as sales_count' => fn (Builder $items) => $items->whereHas('order', Order::successfulSaleConstraint())])
                ->orderByDesc('sales_count')->orderByDesc('published_at'),
            'newest' => $query->orderByDesc('published_at'),
            'price_asc', 'price_desc' => $query->orderByRaw(
                'CASE WHEN sale_price_cents IS NOT NULL AND (sale_starts_at IS NULL OR sale_starts_at <= ?) AND (sale_ends_at IS NULL OR sale_ends_at > ?) THEN sale_price_cents ELSE price_cents END ' . ($sort === 'price_asc' ? 'ASC' : 'DESC'),
                [now(), now()]
            ),
            default => $term !== ''
                ? $query->orderByRaw('CASE WHEN name LIKE ? THEN 0 WHEN name LIKE ? THEN 1 ELSE 2 END', [$term . '%', '%' . $term . '%'])->orderByDesc('is_featured')
                : $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('published_at'),
        };

        return $sort;
    }
}
