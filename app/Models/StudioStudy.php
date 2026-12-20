<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class StudioStudy extends Model
{
    public const SOURCES = [
        'image' => 'Upload or image URL',
        'studio_film' => 'Studio film poster',
        'profile' => 'Engineer profile photo',
    ];

    protected $fillable = ['title', 'caption', 'alt_text', 'image_source', 'image_path', 'image_url', 'sort_order', 'is_published'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_published' => 'boolean'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public static function fromLegacy(array $card, int $position): self
    {
        $source = match ($card['image']) {
            '@studio-film' => 'studio_film',
            '@profile' => 'profile',
            default => 'image',
        };

        return new self([
            'title' => $source === 'profile' || ($card['title'] ?? null) === '@studio-film' ? null : ($card['title'] ?? null),
            'caption' => $source === 'profile' || ($card['caption'] ?? null) === '@studio-film' ? null : ($card['caption'] ?? ''),
            'image_source' => $source,
            'image_url' => $source === 'image' ? $card['image'] : null,
            'sort_order' => $position,
            'is_published' => true,
        ]);
    }

    public function displayTitle(array $studioCopy, ?PortfolioProfile $profile): ?string
    {
        return $this->title ?? match ($this->image_source) {
            'studio_film' => $studioCopy['studio_film_title'] ?? null,
            'profile' => $profile?->name,
            default => null,
        };
    }

    public function displayCaption(array $studioCopy, ?PortfolioProfile $profile): ?string
    {
        return $this->caption ?? match ($this->image_source) {
            'studio_film' => $studioCopy['studio_film_caption'] ?? null,
            'profile' => $profile?->title,
            default => null,
        };
    }

    public function imageUrl(array $studioCopy, ?PortfolioProfile $profile): ?string
    {
        if ($this->image_source === 'profile') {
            return $profile?->photoUrl();
        }
        if ($this->image_path && $this->image_source === 'image') {
            return Storage::disk('public')->url($this->image_path);
        }

        $url = $this->image_source === 'studio_film' ? ($studioCopy['studio_film_poster'] ?? null) : $this->image_url;

        return filled($url) ? url($url) : null;
    }
}
