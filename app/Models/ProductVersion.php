<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $product_id
 * @property string $version
 * @property string|null $release_notes
 * @property \Carbon\CarbonImmutable|null $released_at
 * @property \Carbon\CarbonImmutable|null $notified_at
 */
class ProductVersion extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'version', 'release_notes', 'released_at', 'notified_at'];

    protected function casts(): array
    {
        return [
            'released_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return HasMany<ProductAsset, $this>
     */
    public function assets(): HasMany
    {
        return $this->hasMany(ProductAsset::class);
    }
}
