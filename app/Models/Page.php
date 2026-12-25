<?php

namespace App\Models;

use App\Concerns\FlushesStorefrontCache;
use App\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $summary
 * @property string|null $body
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property bool $is_published
 * @property string|null $footer_group
 * @property int $sort_order
 * @property \Carbon\CarbonImmutable|null $updated_at
 */
class Page extends Model
{
    use FlushesStorefrontCache;
    use HasFactory;
    use HasUniqueSlug;

    public const FOOTER_GROUPS = ['company' => 'Company', 'support' => 'Support', 'legal' => 'Legal'];

    /** Slugs served at the site root (e.g. /about) instead of /pages/{slug}. */
    public const ROOT_SLUGS = ['about', 'support', 'licensing', 'privacy-policy', 'terms', 'refund-policy', 'delivery-policy', 'how-we-work'];

    protected $fillable = [
        'title', 'slug', 'summary', 'body', 'sections', 'draft_payload', 'meta_title',
        'meta_description', 'og_image_path', 'canonical_url', 'is_indexable',
        'is_published', 'published_at', 'footer_group', 'sort_order',
        'updated_by', 'managed_by', 'content_hash',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_indexable' => 'boolean',
            'sort_order' => 'integer',
            'sections' => 'array',
            'draft_payload' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function url(): string
    {
        return in_array($this->slug, self::ROOT_SLUGS, true)
            ? url($this->slug)
            : route('storefront.pages.show', $this->slug);
    }
}
