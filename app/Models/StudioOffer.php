<?php

namespace App\Models;

use App\Support\CatalogMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudioOffer extends Model
{
    protected $fillable = [
        'service_id', 'slug', 'title', 'summary', 'audience', 'exclusions', 'features', 'steps', 'faqs', 'chat_examples',
        'demo_category', 'artwork', 'media_path', 'media_type', 'media_alt', 'media_gallery',
        'show_in_gallery', 'clip_duration', 'orientation', 'is_published', 'sort_order',
        'problem', 'stakes', 'outcome', 'email_subject', 'email_preview', 'email_body',
        'campaign_cta_label', 'campaign_utm', 'redirect_to', 'managed_by', 'content_hash',
    ];

    protected function casts(): array
    {
        return ['features' => 'array', 'steps' => 'array', 'faqs' => 'array', 'chat_examples' => 'array', 'media_gallery' => 'array', 'is_published' => 'boolean', 'show_in_gallery' => 'boolean'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(OfferTier::class)->orderBy('sort_order')->orderBy('id');
    }

    public function mediaUrl(): string
    {
        $cover = $this->mediaItems()[0] ?? null;

        return $cover ? CatalogMedia::url($cover) : $this->posterUrl();
    }

    public function mediaItems(): array
    {
        return $this->media_gallery ?? CatalogMedia::legacy($this->media_path, $this->media_type, $this->media_alt);
    }

    public function posterUrl(): string
    {
        $image = collect($this->mediaItems())->first(fn (array $item) => ! CatalogMedia::isVideo($item));

        return $image ? CatalogMedia::url($image) : asset('img/studies/' . $this->artwork);
    }

    public const ARTWORK = ['offer-film.svg' => 'Film strip', 'offer-dialogue.svg' => 'Conversation', 'offer-page.svg' => 'Responsive page', 'offer-system.svg' => 'System diagram', 'harmonic-knot.webp' => 'Harmonic knot', 'phase-fold.webp' => 'Phase fold', 'standing-wave.webp' => 'Standing wave', 'quire-opened.svg' => 'Open folio'];
}
