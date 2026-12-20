<?php

namespace App\Models;

use App\Concerns\FlushesStorefrontCache;
use App\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 */
class Tag extends Model
{
    use FlushesStorefrontCache;
    use HasFactory;
    use HasUniqueSlug;

    protected $fillable = ['name', 'slug'];

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    public function url(): string
    {
        return route('storefront.tags.show', $this->slug);
    }
}
