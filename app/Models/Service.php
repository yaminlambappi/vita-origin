<?php

namespace App\Models;

use App\Support\CatalogMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read ServiceCategory|null $category
 * @property array<int, array{q: string, a: string}>|null $faqs
 */
class Service extends Model
{
    protected $fillable = [
        'service_category_id', 'name', 'slug', 'summary', 'body', 'features', 'pricing_note', 'faqs',
        'image_path', 'media_gallery', 'is_published', 'published', 'sort_order', 'seo_title', 'seo_description',
        'tagline', 'problem', 'stakes', 'outcome', 'deliverables', 'process_steps', 'timeline', 'who_its_for',
        'starting_price', 'currency', 'price_bdt', 'billing_type', 'monthly_price', 'price_note', 'is_price_public',
        'cta_label', 'cta_url', 'icon', 'is_featured', 'demo_url', 'redirect_to', 'managed_by', 'content_hash',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'faqs' => 'array',
            'deliverables' => 'array',
            'process_steps' => 'array',
            'media_gallery' => 'array',
            'is_published' => 'boolean',
            'is_price_public' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(StudioOffer::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function url(): string
    {
        return route('storefront.products.show', $this->slug);
    }

    public function imageUrl(): ?string
    {
        $image = collect($this->mediaItems())->first(fn (array $item) => ! CatalogMedia::isVideo($item));

        return $image ? CatalogMedia::url($image) : null;
    }

    public function mediaItems(): array
    {
        return $this->media_gallery ?? CatalogMedia::legacy($this->image_path, 'image/jpeg');
    }
}
