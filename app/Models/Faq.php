<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $question
 * @property string $answer
 * @property string $group
 * @property int $sort_order
 * @property bool $is_published
 */
class Faq extends Model
{
    use HasFactory;

    public const GROUPS = [
        'booking' => 'Booking questions',
        'general' => 'General',
        'purchasing' => 'Purchasing & payment',
        'delivery' => 'Downloads & delivery',
        'licensing' => 'Licensing',
        'support' => 'Support & updates',
    ];

    protected $fillable = ['question', 'answer', 'group', 'sort_order', 'is_published', 'slug', 'managed_by', 'content_hash'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
