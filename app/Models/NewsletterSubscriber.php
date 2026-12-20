<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $email
 * @property string|null $name
 * @property string $status
 * @property string $token
 * @property string|null $source
 * @property string|null $ip_address
 * @property \Carbon\CarbonImmutable|null $confirmed_at
 * @property \Carbon\CarbonImmutable|null $unsubscribed_at
 * @property \Carbon\CarbonImmutable|null $created_at
 */
class NewsletterSubscriber extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_SUBSCRIBED = 'subscribed';

    public const STATUS_UNSUBSCRIBED = 'unsubscribed';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending confirmation',
        self::STATUS_SUBSCRIBED => 'Subscribed',
        self::STATUS_UNSUBSCRIBED => 'Unsubscribed',
    ];

    protected $fillable = ['email', 'name', 'status', 'token', 'source', 'ip_address', 'confirmed_at', 'unsubscribed_at'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    public function scopeSubscribed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SUBSCRIBED);
    }

    public static function newToken(): string
    {
        return Str::random(64);
    }
}
