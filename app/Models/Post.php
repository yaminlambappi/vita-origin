<?php

namespace App\Models;

use App\Concerns\FlushesStorefrontCache;
use App\Concerns\HasPublicationStatus;
use App\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string|null $body
 * @property string $status
 * @property \Carbon\CarbonImmutable|null $published_at
 * @property int|null $author_id
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property \Carbon\CarbonImmutable|null $updated_at
 */
class Post extends Model implements HasMedia
{
    use FlushesStorefrontCache;
    use HasFactory;
    use HasPublicationStatus;
    use HasUniqueSlug;
    use InteractsWithMedia;

    protected $fillable = ['title', 'slug', 'excerpt', 'body', 'status', 'published_at', 'author_id', 'meta_title', 'meta_description'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_SCHEDULED => 'Scheduled',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function url(): string
    {
        return route('storefront.blog.show', $this->slug);
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->body)) / 220));
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        $media = $this->getFirstMedia('cover');

        return $media?->getUrl($media->hasGeneratedConversion($conversion) ? $conversion : '');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')->singleFile()->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')->nonQueued()->fit(Fit::Crop, 960, 540)->format('webp');
        $this->addMediaConversion('large')->nonQueued()->fit(Fit::Max, 1600, 900)->format('webp');
        $this->addMediaConversion('og')->nonQueued()->fit(Fit::Crop, 1200, 630)->format('jpg');
    }
}
