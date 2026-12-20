<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Customer testimonial. Only genuine testimonials (with a verifiable source) should be published.
 *
 * @property int $id
 * @property string $name
 * @property string|null $role
 * @property string|null $company
 * @property string $quote
 * @property int|null $product_id
 * @property string|null $source_url
 * @property bool $is_published
 * @property int $sort_order
 */
class Testimonial extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'role', 'company', 'quote', 'product_id', 'source_url', 'is_published', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }
}
