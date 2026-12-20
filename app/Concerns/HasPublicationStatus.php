<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Shared status handling for models with draft/published/scheduled/unpublished/archived states.
 * "scheduled" content becomes visible automatically once its published_at time has passed.
 */
trait HasPublicationStatus
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_UNPUBLISHED = 'unpublished';

    public const STATUS_ARCHIVED = 'archived';

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PUBLISHED => 'Published',
            self::STATUS_SCHEDULED => 'Scheduled',
            self::STATUS_UNPUBLISHED => 'Unpublished',
            self::STATUS_ARCHIVED => 'Archived',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return (static::publishedConstraint())($query);
    }

    /**
     * The "published" constraint as a closure, for whereHas()/withCount() on relations.
     */
    public static function publishedConstraint(): \Closure
    {
        $model = static::query()->getModel();

        return fn (Builder $query) => $query
            ->whereIn($model->qualifyColumn('status'), [self::STATUS_PUBLISHED, self::STATUS_SCHEDULED])
            ->whereNotNull($model->qualifyColumn('published_at'))
            ->where($model->qualifyColumn('published_at'), '<=', now());
    }

    public function isPublished(): bool
    {
        return in_array($this->status, [self::STATUS_PUBLISHED, self::STATUS_SCHEDULED], true)
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(now());
    }

    public function statusBadge(): string
    {
        $status = $this->isPublished() ? self::STATUS_PUBLISHED : $this->status;
        $class = [
            self::STATUS_PUBLISHED => 'success',
            self::STATUS_SCHEDULED => 'info',
            self::STATUS_DRAFT => 'secondary',
            self::STATUS_UNPUBLISHED => 'warning',
            self::STATUS_ARCHIVED => 'dark',
        ][$status] ?? 'secondary';

        return '<span class="badge badge-light-' . $class . '">' . e(static::statuses()[$status] ?? ucfirst($status)) . '</span>';
    }

    /**
     * Normalise status and published_at when saving from the admin.
     */
    public static function resolvePublication(string $status, mixed $publishedAt, ?\DateTimeInterface $currentPublishedAt = null): array
    {
        $publishedAt = $publishedAt ? Carbon::parse($publishedAt) : null;
        $current = $currentPublishedAt ? Carbon::instance($currentPublishedAt) : null;

        if ($status === self::STATUS_SCHEDULED && (! $publishedAt || ! $publishedAt->isFuture())) {
            $status = self::STATUS_PUBLISHED;
        }

        if ($status === self::STATUS_PUBLISHED) {
            $publishedAt = match (true) {
                $publishedAt !== null && ! $publishedAt->isFuture() => $publishedAt,
                $current !== null && ! $current->isFuture() => $current,
                default => now(),
            };
        }

        return [$status, $publishedAt];
    }
}
