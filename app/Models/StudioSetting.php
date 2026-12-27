<?php

namespace App\Models;

use App\Services\Content\StorefrontContent;
use App\Settings\GeneralSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * @property array|null $page_copy
 * @property array|null $page_sections
 * @property string|null $hero_video_path
 */
class StudioSetting extends Model
{
    public const KNOWLEDGE_FIELDS = [
        'business' => 'Business, ideal clients and industries',
        'solutions' => 'Solutions, use cases and examples',
        'qualification' => 'Discovery questions and package fit',
        'delivery' => 'Delivery process, policies and limitations',
        'handoff' => 'When and how to involve the studio',
    ];

    public const SECTION_FIELDS = [
        'start_here' => ['title', 'caption', 'url', 'image'],
        'fan' => ['image', 'title', 'url'],
        'menu_images' => ['image'],
        'primary_links' => ['title', 'url'],
        'secondary_links' => ['title', 'url'],
        'footer_links' => ['title', 'url'],
        'support_links' => ['title', 'caption', 'url'],
        'assistant_prompts' => ['title'],
        'demos' => ['title', 'description', 'category', 'offer', 'duration', 'orientation', 'video', 'poster', 'captions'],
    ];

    public const PAGE_COPY_IMAGE_FIELDS = ['studio_film_poster', 'services_directory_image'];

    public const SECTION_IMAGE_FIELDS = [
        'start_here' => ['image'],
        'fan' => ['image'],
        'menu_images' => ['image'],
        'demos' => ['poster'],
    ];

    protected $fillable = [
        'assistant_knowledge', 'hero_video_path', 'page_copy', 'page_sections', 'hero_eyebrow', 'hero_title', 'hero_body', 'intro', 'why_items', 'process_steps',
        'cta_title', 'cta_body', 'cta_label',
        'show_services', 'show_projects', 'show_skills', 'show_founder', 'show_insights', 'show_products', 'show_testimonials',
        'seo_title', 'seo_description',
        'founding_spots_remaining', 'content_version', 'managed_by', 'content_hash',
    ];

    protected function casts(): array
    {
        return [
            'assistant_knowledge' => 'array',
            'page_copy' => 'array',
            'page_sections' => 'array',
            'why_items' => 'array',
            'process_steps' => 'array',
            'show_services' => 'boolean',
            'show_projects' => 'boolean',
            'show_skills' => 'boolean',
            'show_founder' => 'boolean',
            'show_insights' => 'boolean',
            'show_products' => 'boolean',
            'show_testimonials' => 'boolean',
        ];
    }

    public function heroVideoUrl(): ?string
    {
        return $this->hero_video_path
            ? Storage::disk('public')->url($this->hero_video_path)
            : (filled($this->page_copy['studio_film_url'] ?? null) ? url($this->page_copy['studio_film_url']) : null);
    }

    public static function contentRedirect(string $type, string $slug): ?string
    {
        return static::publicSettings()->page_sections['redirects'][$type][$slug] ?? null;
    }

    public static function publicCopy(): array
    {
        return static::publicSettings()->resolvedCopy(app(GeneralSettings::class)->brand_name);
    }

    public function resolvedCopy(string $brand): array
    {
        return array_map(fn (?string $text) => str_replace(':brand', $brand, $text ?? ''), $this->page_copy ?? []);
    }

    public static function current(): self
    {
        return static::query()->firstOrFail();
    }

    public static function publicSettings(): self
    {
        return static::query()->first() ?? new self(StorefrontContent::launchDefaults()['studio']);
    }
}
