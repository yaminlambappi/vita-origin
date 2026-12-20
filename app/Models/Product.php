<?php

namespace App\Models;

use App\Concerns\FlushesStorefrontCache;
use App\Concerns\HasPublicationStatus;
use App\Concerns\HasUniqueSlug;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $tagline
 * @property string|null $short_description
 * @property string|null $description
 * @property string $status
 * @property \Carbon\CarbonImmutable|null $published_at
 * @property bool $is_featured
 * @property int $sort_order
 * @property int $price_cents
 * @property int|null $sale_price_cents
 * @property \Carbon\CarbonImmutable|null $sale_starts_at
 * @property \Carbon\CarbonImmutable|null $sale_ends_at
 * @property string|null $current_version
 * @property string|null $preview_url
 * @property string|null $documentation_url
 * @property array|null $features
 * @property array|null $benefits
 * @property array|null $use_cases
 * @property array|null $requirements
 * @property array|null $technologies
 * @property array|null $deliverables
 * @property array|null $faqs
 * @property string|null $installation_instructions
 * @property string|null $license_name
 * @property string|null $license_summary
 * @property string|null $support_info
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $gumroad_product_id
 * @property string|null $gumroad_url
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 */
class Product extends Model implements HasMedia
{
    use FlushesStorefrontCache;
    use HasFactory;
    use HasPublicationStatus;
    use HasUniqueSlug;
    use InteractsWithMedia;

    public const LIST_FIELDS = ['features', 'benefits', 'use_cases', 'requirements', 'technologies', 'deliverables'];

    protected $fillable = [
        'name', 'slug', 'tagline', 'short_description', 'description', 'status', 'published_at',
        'is_featured', 'sort_order', 'price_cents', 'sale_price_cents', 'sale_starts_at', 'sale_ends_at',
        'current_version', 'preview_url', 'documentation_url', 'features', 'benefits', 'use_cases',
        'requirements', 'technologies', 'deliverables', 'faqs', 'installation_instructions',
        'license_name', 'license_summary', 'support_info', 'meta_title', 'meta_description',
        'gumroad_product_id', 'gumroad_url', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
            'price_cents' => 'integer',
            'sale_price_cents' => 'integer',
            'features' => 'array',
            'benefits' => 'array',
            'use_cases' => 'array',
            'requirements' => 'array',
            'technologies' => 'array',
            'deliverables' => 'array',
            'faqs' => 'array',
        ];
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function related(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_related', 'product_id', 'related_product_id')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    /**
     * @return HasMany<ProductVersion, $this>
     */
    public function versions(): HasMany
    {
        return $this->hasMany(ProductVersion::class)->orderByDesc('released_at')->orderByDesc('id');
    }

    /**
     * @return HasMany<ProductAsset, $this>
     */
    public function assets(): HasMany
    {
        return $this->hasMany(ProductAsset::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return BelongsToMany<Bundle, $this>
     */
    public function bundles(): BelongsToMany
    {
        return $this->belongsToMany(Bundle::class)->withPivot('sort_order');
    }

    /**
     * @return BelongsToMany<ProductCollection, $this>
     */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(ProductCollection::class, 'collection_product', 'product_id', 'collection_id')->withPivot('sort_order');
    }

    /**
     * @return BelongsToMany<Discount, $this>
     */
    public function discounts(): BelongsToMany
    {
        return $this->belongsToMany(Discount::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return MorphMany<DailyStat, $this>
     */
    public function stats(): MorphMany
    {
        return $this->morphMany(DailyStat::class, 'trackable');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $term) . '%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('name', 'like', $like)
                ->orWhere('tagline', 'like', $like)
                ->orWhere('short_description', 'like', $like)
                ->orWhereHas('tags', fn (Builder $t) => $t->where('name', 'like', $like))
                ->orWhereHas('categories', fn (Builder $c) => $c->where('name', 'like', $like));
        });
    }

    public function isOnSale(): bool
    {
        if ($this->sale_price_cents === null || $this->sale_price_cents >= $this->price_cents) {
            return false;
        }

        return ($this->sale_starts_at === null || $this->sale_starts_at->isPast())
            && ($this->sale_ends_at === null || $this->sale_ends_at->isFuture());
    }

    public function effectivePriceCents(): int
    {
        return $this->isOnSale() ? (int) $this->sale_price_cents : $this->price_cents;
    }

    public function formattedPrice(): string
    {
        return Money::format($this->effectivePriceCents(), store_currency());
    }

    public function formattedRegularPrice(): string
    {
        return Money::format($this->price_cents, store_currency());
    }

    public function isPurchasable(): bool
    {
        return $this->isPublished() && filled($this->gumroad_url);
    }

    public function url(): string
    {
        return route('storefront.products.show', $this->slug);
    }

    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->name;
    }

    public function seoDescription(): string
    {
        return $this->meta_description ?: ($this->short_description ?: (string) $this->tagline);
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia('cover');

        return $media?->getUrl($media->hasGeneratedConversion($conversion) ? $conversion : '');
    }

    public function registerMediaCollections(): void
    {
        $images = ['image/jpeg', 'image/png', 'image/webp'];

        $this->addMediaCollection('cover')->singleFile()->acceptsMimeTypes($images);
        $this->addMediaCollection('gallery')->acceptsMimeTypes($images);
        $this->addMediaCollection('og')->singleFile()->acceptsMimeTypes($images);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')->nonQueued()->fit(Fit::Crop, 480, 360)->format('webp');
        $this->addMediaConversion('card')->nonQueued()->fit(Fit::Crop, 960, 720)->format('webp');
        $this->addMediaConversion('large')->nonQueued()->performOnCollections('cover', 'gallery')->fit(Fit::Max, 1920, 1440)->format('webp');
        $this->addMediaConversion('og')->nonQueued()->performOnCollections('cover', 'og')->fit(Fit::Crop, 1200, 630)->format('jpg');
    }

    protected static function booted(): void
    {
        static::deleting(function (Product $product) {
            $product->assets()->get()->each->delete();
        });
    }
}
