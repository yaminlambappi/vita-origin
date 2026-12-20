<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $provider
 * @property string $resource_name
 * @property string|null $external_id
 * @property string $idempotency_key
 * @property array $payload
 * @property string $signature_status
 * @property string $status
 * @property int $attempts
 * @property int $duplicate_count
 * @property string|null $error
 * @property int|null $order_id
 * @property string|null $ip_address
 * @property \Carbon\CarbonImmutable|null $processed_at
 * @property \Carbon\CarbonImmutable|null $created_at
 */
class WebhookEvent extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSED = 'processed';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_INVALID = 'invalid';

    public const STATUS_IGNORED = 'ignored';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_PROCESSED => 'Processed',
        self::STATUS_FAILED => 'Failed',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_INVALID => 'Invalid',
        self::STATUS_IGNORED => 'Ignored',
    ];

    protected $fillable = [
        'provider', 'resource_name', 'external_id', 'idempotency_key', 'payload', 'signature_status',
        'status', 'attempts', 'duplicate_count', 'error', 'order_id', 'ip_address', 'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'attempts' => 'integer',
            'duplicate_count' => 'integer',
            'processed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public static function keyFor(string $provider, string $resource, string $externalId): string
    {
        return hash('sha256', "{$provider}|{$resource}|{$externalId}");
    }

    public function isFinal(): bool
    {
        return in_array($this->status, [self::STATUS_PROCESSED, self::STATUS_IGNORED, self::STATUS_INVALID], true);
    }

    public function statusBadge(): string
    {
        $class = [
            self::STATUS_PROCESSED => 'success',
            self::STATUS_PENDING => 'info',
            self::STATUS_FAILED => 'danger',
            self::STATUS_REJECTED => 'danger',
            self::STATUS_INVALID => 'warning',
            self::STATUS_IGNORED => 'secondary',
        ][$this->status] ?? 'secondary';

        return '<span class="badge badge-light-' . $class . '">' . e(self::STATUSES[$this->status] ?? $this->status) . '</span>';
    }
}
