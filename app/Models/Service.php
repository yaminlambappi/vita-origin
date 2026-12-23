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

    protected $attributes = [
        'summary' => '',
        'body' => '',
        'pricing_note' => 'Pricing is confirmed in writing.',
        'is_published' => true,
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

    protected static function booted(): void
    {
        static::creating(function (self $service): void {
            if (! $service->service_category_id) {
                $service->service_category_id = ServiceCategory::query()->value('id')
                    ?: ServiceCategory::query()->create(['name' => 'Drinking water', 'slug' => 'water', 'is_published' => true])->id;
            }
            if ($service->slug && ! $service->managed_by) {
                static::query()->where('slug', $service->slug)->whereIn('managed_by', ['seeder', 'catalog-seeder'])->delete();
            }
        });
    }

    public function setPublishedAttribute(mixed $value): void
    {
        $this->attributes['is_published'] = (bool) $value;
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

    public function familySlug(): string
    {
        $slug = $this->relationLoaded('category') ? $this->category?->slug : ($this->category?->slug ?? $this->icon);

        return in_array($slug, ['water', 'electrolyte', 'juice'], true) ? $slug : 'water';
    }

    public function previewImageUrl(): ?string
    {
        if ($url = $this->imageUrl()) {
            return $url;
        }

        $family = $this->category?->slug ?: $this->icon;
        if (app()->environment('local', 'testing') && in_array($family, ['water', 'electrolyte', 'juice'], true)) {
            return asset('liquid/' . $family . '.webp');
        }

        return null;
    }

    public function mediaItems(): array
    {
        if (is_array($this->media_gallery) && $this->media_gallery !== []) {
            return $this->media_gallery;
        }

        return CatalogMedia::legacy($this->image_path, 'image/jpeg');
    }
}
