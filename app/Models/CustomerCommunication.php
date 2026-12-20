<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Record of an email sent (or attempted) to a customer.
 *
 * @property int $id
 * @property int|null $customer_id
 * @property string $email
 * @property string $type
 * @property string $subject
 * @property string $status
 * @property string|null $error
 * @property \Carbon\CarbonImmutable|null $sent_at
 */
class CustomerCommunication extends Model
{
    public const STATUS_QUEUED = 'queued';

    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    protected $fillable = ['customer_id', 'email', 'type', 'subject', 'status', 'related_type', 'related_id', 'error', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}
