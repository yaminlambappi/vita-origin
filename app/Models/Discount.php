<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Discount code mirrored from a Gumroad offer code. Gumroad applies the actual
 * discount at checkout; Vita-Origin validates it server-side for display and reporting.
 *
 * @property int $id
 * @property string $code
 * @property string|null $description
 * @property string $type
 * @property int $value
 * @property \Carbon\CarbonImmutable|null $starts_at
 * @property \Carbon\CarbonImmutable|null $ends_at
 * @property int|null $usage_limit
 * @property int $used_count
 * @property bool $applies_to_all
 * @property bool $is_active
 */
class Discount extends Model
{
    use HasFactory;

    public const TYPE_PERCENT = 'percent';

    public const TYPE_FIXED = 'fixed';

    public const TYPES = [self::TYPE_PERCENT => 'Percentage', self::TYPE_FIXED => 'Fixed amount'];

    protected $fillable = ['code', 'description', 'type', 'value', 'starts_at', 'ends_at', 'usage_limit', 'used_count', 'applies_to_all', 'is_active'];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'applies_to_all' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    /**
     * @return HasMany<DiscountUsage, $this>
     */
    public function usages(): HasMany
    {
        return $this->hasMany(DiscountUsage::class);
    }

    public static function normalizeCode(?string $code): string
    {
        return Str::upper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }

    public function setCodeAttribute(string $value): void
    {
        $this->attributes['code'] = static::normalizeCode($value);
    }

    /**
     * Reason the code cannot be used right now, or null when it is valid.
     */
    public function unavailableReason(): ?string
    {
        return match (true) {
            ! $this->is_active => 'This code is not active.',
            $this->starts_at !== null && $this->starts_at->isFuture() => 'This code is not valid yet.',
            $this->ends_at !== null && $this->ends_at->isPast() => 'This code has expired.',
            $this->usage_limit !== null && $this->used_count >= $this->usage_limit => 'This code has reached its usage limit.',
            default => null,
        };
    }

    public function appliesToProduct(Product $product): bool
    {
        if ($this->applies_to_all) {
            return true;
        }

        return $this->relationLoaded('products')
            ? $this->products->contains('id', $product->id)
            : $this->products()->whereKey($product->id)->exists();
    }

    public function discountedCents(int $cents): int
    {
        $off = $this->type === self::TYPE_PERCENT
            ? (int) round($cents * min(100, $this->value) / 100)
            : $this->value;

        return max(0, $cents - $off);
    }

    public function label(): string
    {
        return $this->type === self::TYPE_PERCENT
            ? $this->value . '% off'
            : Money::format($this->value, store_currency()) . ' off';
    }
}
