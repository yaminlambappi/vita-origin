<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $reference
 * @property int $customer_id
 * @property string $source
 * @property string|null $gumroad_sale_id
 * @property string|null $gumroad_order_number
 * @property string|null $gumroad_product_id
 * @property string|null $gumroad_product_permalink
 * @property string $product_name
 * @property string $currency
 * @property string|null $listed_currency
 * @property int $amount_cents
 * @property int $gumroad_fee_cents
 * @property int $refunded_amount_cents
 * @property int|null $discount_id
 * @property string|null $discount_code
 * @property string $status
 * @property bool $is_test
 * @property string $verification
 * @property \Carbon\CarbonImmutable $purchased_at
 * @property \Carbon\CarbonImmutable|null $refunded_at
 * @property \Carbon\CarbonImmutable|null $disputed_at
 * @property \Carbon\CarbonImmutable|null $access_revoked_at
 * @property \Carbon\CarbonImmutable|null $confirmation_sent_at
 * @property string|null $license_key
 * @property string|null $ip_country
 * @property string|null $referrer
 * @property array|null $metadata
 * @property bool $needs_attention
 * @property \Carbon\CarbonImmutable|null $created_at
 */
class Order extends Model
{
    use HasFactory;

    public const STATUS_PAID = 'paid';

    public const STATUS_PARTIALLY_REFUNDED = 'partially_refunded';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_DISPUTED = 'disputed';

    public const STATUS_CHARGEBACK = 'chargeback';

    /** Statuses whose purchase grants product access. */
    public const ACCESS_STATUSES = [self::STATUS_PAID, self::STATUS_PARTIALLY_REFUNDED];

    public const STATUSES = [
        self::STATUS_PAID => 'Paid',
        self::STATUS_PARTIALLY_REFUNDED => 'Partially refunded',
        self::STATUS_REFUNDED => 'Refunded',
        self::STATUS_DISPUTED => 'Disputed',
        self::STATUS_CHARGEBACK => 'Chargeback',
    ];

    protected $fillable = [
        'reference', 'customer_id', 'source', 'gumroad_sale_id', 'gumroad_order_number', 'gumroad_product_id',
        'gumroad_product_permalink', 'product_name', 'currency', 'listed_currency', 'amount_cents',
        'gumroad_fee_cents', 'refunded_amount_cents', 'discount_id', 'discount_code', 'status', 'is_test',
        'verification', 'purchased_at', 'refunded_at', 'disputed_at', 'access_revoked_at',
        'confirmation_sent_at', 'license_key', 'ip_country', 'referrer', 'metadata', 'needs_attention',
    ];

    protected $hidden = ['license_key'];

    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'gumroad_fee_cents' => 'integer',
            'refunded_amount_cents' => 'integer',
            'is_test' => 'boolean',
            'needs_attention' => 'boolean',
            'purchased_at' => 'datetime',
            'refunded_at' => 'datetime',
            'disputed_at' => 'datetime',
            'access_revoked_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
            'license_key' => 'encrypted',
            'metadata' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return BelongsTo<Discount, $this>
     */
    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    /**
     * @return HasMany<WebhookEvent, $this>
     */
    public function webhookEvents(): HasMany
    {
        return $this->hasMany(WebhookEvent::class)->latest();
    }

    /** Real (non-test) orders, for revenue reporting. */
    public function scopeCountable(Builder $query): Builder
    {
        return $query->where('is_test', false);
    }

    public function scopeGrantingAccess(Builder $query): Builder
    {
        return (static::grantingAccessConstraint())($query);
    }

    /**
     * Orders that currently grant product access, as a closure for whereHas().
     */
    public static function grantingAccessConstraint(): \Closure
    {
        return fn (Builder $query) => $query
            ->whereIn('orders.status', self::ACCESS_STATUSES)
            ->whereNull('orders.access_revoked_at');
    }

    /**
     * Real (non-test) successful sales, as a closure for whereHas() — used for popularity.
     */
    public static function successfulSaleConstraint(): \Closure
    {
        return fn (Builder $query) => $query
            ->where('orders.is_test', false)
            ->whereIn('orders.status', self::ACCESS_STATUSES);
    }

    public function grantsAccess(): bool
    {
        return in_array($this->status, self::ACCESS_STATUSES, true) && $this->access_revoked_at === null;
    }

    public function netCents(): int
    {
        return max(0, $this->amount_cents - $this->refunded_amount_cents);
    }

    public function formattedAmount(): string
    {
        return Money::format($this->amount_cents, $this->currency);
    }

    public function statusBadge(): string
    {
        $class = [
            self::STATUS_PAID => 'success',
            self::STATUS_PARTIALLY_REFUNDED => 'warning',
            self::STATUS_REFUNDED => 'danger',
            self::STATUS_DISPUTED => 'warning',
            self::STATUS_CHARGEBACK => 'danger',
        ][$this->status] ?? 'secondary';

        return '<span class="badge badge-light-' . $class . '">' . e(self::STATUSES[$this->status] ?? $this->status) . '</span>';
    }

    public static function generateReference(): string
    {
        do {
            $reference = 'LL-' . now()->format('ymd') . '-' . Str::upper(Str::random(6));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }
}
