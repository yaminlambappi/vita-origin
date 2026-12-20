<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class WorkExperience extends Model
{
    public const TYPES = [
        'full_time' => 'Full-time',
        'part_time' => 'Part-time',
        'contract' => 'Contract',
        'freelance' => 'Freelance',
    ];

    protected $fillable = [
        'company', 'position', 'employment_type', 'started_on', 'ended_on', 'is_current',
        'responsibilities', 'technologies', 'achievements', 'sort_order', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'started_on' => 'date',
            'ended_on' => 'date',
            'is_current' => 'boolean',
            'technologies' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderByDesc('is_current')->orderByDesc('started_on')->orderBy('sort_order');
    }

    public function period(): string
    {
        $start = $this->started_on?->format('M Y');
        $end = $this->is_current ? 'Present' : $this->ended_on?->format('M Y');

        return trim($start . ($end ? ' — ' . $end : ''));
    }

    /**
     * @return list<string>
     */
    public function responsibilityLines(): array
    {
        return self::parseBulletLines($this->responsibilities);
    }

    /**
     * @return list<string>
     */
    public function achievementLines(): array
    {
        return self::parseBulletLines($this->achievements);
    }

    /**
     * @return list<string>
     */
    private static function parseBulletLines(?string $text): array
    {
        if (! is_string($text) || trim($text) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];

        return array_values(array_filter(array_map(
            static fn (string $line): string => trim((string) preg_replace('/^\s*[-•*]\s*/u', '', $line)),
            $lines,
        ), static fn (string $line): bool => $line !== ''));
    }
}
