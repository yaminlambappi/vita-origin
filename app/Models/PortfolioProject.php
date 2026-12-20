<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PortfolioProject extends Model
{
    protected $fillable = [
        'title', 'slug', 'cover_path', 'gallery', 'summary', 'problem', 'solution', 'implementation',
        'stack', 'features', 'live_url', 'github_url', 'is_private', 'is_featured', 'is_published',
        'sort_order', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'stack' => 'array',
            'features' => 'array',
            'is_private' => 'boolean',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function url(): string
    {
        return route('storefront.portfolio.projects.show', $this->slug);
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    /**
     * @return list<string>
     */
    public function galleryUrls(): array
    {
        return array_values(array_filter(array_map(
            fn ($path) => $path ? Storage::disk('public')->url($path) : null,
            $this->gallery ?? [],
        )));
    }
}
