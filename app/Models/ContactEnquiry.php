<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $customer_id
 * @property string $name
 * @property string $email
 * @property string $type
 * @property string $subject
 * @property string|null $order_reference
 * @property string $message
 * @property string $status
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property \Carbon\CarbonImmutable|null $responded_at
 * @property \Carbon\CarbonImmutable|null $created_at
 */
class ContactEnquiry extends Model
{
    use HasFactory;

    public const TYPES = [
        'general' => 'General question',
        'support' => 'Help with work already delivered',
        'sales' => 'A new project',
        'licensing' => 'A written agreement',
    ];

    public const STATUSES = [
        'new' => 'New',
        'open' => 'Open',
        'resolved' => 'Resolved',
        'closed' => 'Closed',
        'spam' => 'Spam',
    ];

    protected $fillable = ['customer_id', 'name', 'email', 'type', 'subject', 'order_reference', 'message', 'status', 'ip_address', 'user_agent', 'responded_at', 'phone', 'service_name', 'budget', 'source_page'];

    protected function casts(): array
    {
        return ['responded_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<EnquiryReply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(EnquiryReply::class)->oldest();
    }

    public function statusBadge(): string
    {
        $class = ['new' => 'primary', 'open' => 'info', 'resolved' => 'success', 'closed' => 'secondary', 'spam' => 'danger'][$this->status] ?? 'secondary';

        return '<span class="badge badge-light-' . $class . '">' . e(self::STATUSES[$this->status] ?? $this->status) . '</span>';
    }
}
