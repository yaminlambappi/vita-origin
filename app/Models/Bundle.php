<?php

namespace App\Models;

use App\Concerns\FlushesStorefrontCache;
use App\Concerns\HasPublicationStatus;
use App\Concerns\HasUniqueSlug;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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
 * @property string|null $description
 * @property int $price_cents
 * @property string $status
 * @property \Carbon\CarbonImmutable|null $published_at
 * @property bool $is_featured
 * @property int $sort_order
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $gumroad_product_id
 * @property string|null $gumroad_url
 */
class Bundle extends Model implements HasMedia
{
    use FlushesStorefrontCache;
    use HasFactory;
    use HasPublicationStatus;
    use HasUniqueSlug;
    use InteractsWithMedia;

    protected $fillable = [
        'name', 'slug', 'tagline', 'description', 'price_cents', 'status', 'published_at', 'is_featured',
        'sort_order', 'meta_title', 'meta_description', 'gumroad_product_id', 'gumroad_url',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'price_cents' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot('sort_order')->orderByPivot('sort_order');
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
     * Combined current price of the included products when bought individually.
     */
    public function individualTotalCents(): int
    {
        return (int) $this->products->sum(fn (Product $product) => $product->effectivePriceCents());
    }

    public function savingsCents(): int
    {
        return max(0, $this->individualTotalCents() - $this->price_cents);
    }

    public function formattedPrice(): string
    {
        return Money::format($this->price_cents, store_currency());
    }

    public function isPurchasable(): bool
    {
        return $this->isPublished() && filled($this->gumroad_url);
    }

    public function url(): string
    {
        return route('storefront.bundles.show', $this->slug);
    }

    public function imageUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia('image');

        return $media?->getUrl($media->hasGeneratedConversion($conversion) ? $conversion : '');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')->singleFile()->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')->nonQueued()->fit(Fit::Crop, 960, 720)->format('webp');
        $this->addMediaConversion('og')->nonQueued()->fit(Fit::Crop, 1200, 630)->format('jpg');
    }
}
