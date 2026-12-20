<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class PortfolioProfile extends Model
{
    protected $fillable = [
        'name', 'title', 'introduction', 'photo_path', 'location', 'availability', 'email',
        'resume_path', 'resume_name', 'social_links', 'highlights', 'philosophy', 'can_build', 'process_steps',
        'seo_title', 'seo_description', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
            'highlights' => 'array',
            'can_build' => 'array',
            'process_steps' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrFail();
    }

    public function publicIntroduction(): string
    {
        $line = config('storefront_launch.engineer_availability_line');

        return trim(str_replace(
            'Experience, education, and project details are added here only when they are ready to be published.',
            $line ?? '',
            $this->introduction ?? '',
        ));
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
