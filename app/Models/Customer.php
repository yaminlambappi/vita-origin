<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * Storefront customer. Customers sign in with one-time email links; they have no password.
 *
 * @property int $id
 * @property string|null $name
 * @property string $email
 * @property string|null $gumroad_purchaser_id
 * @property string $status
 * @property bool $can_contact
 * @property string|null $login_token_hash
 * @property \Carbon\CarbonImmutable|null $login_token_expires_at
 * @property \Carbon\CarbonImmutable|null $last_login_at
 * @property \Carbon\CarbonImmutable|null $last_purchase_at
 * @property \Carbon\CarbonImmutable|null $created_at
 */
class Customer extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_BLOCKED = 'blocked';

    protected $fillable = ['name', 'email', 'gumroad_purchaser_id', 'status', 'can_contact', 'last_purchase_at'];

    protected $hidden = ['login_token_hash', 'remember_token'];

    protected function casts(): array
    {
        return [
            'can_contact' => 'boolean',
            'login_token_expires_at' => 'datetime',
            'last_login_at' => 'datetime',
            'last_purchase_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest('purchased_at');
    }

    /**
     * @return HasMany<CustomerNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(CustomerNote::class)->latest();
    }

    /**
     * @return HasMany<CustomerCommunication, $this>
     */
    public function communications(): HasMany
    {
        return $this->hasMany(CustomerCommunication::class)->latest();
    }

    /**
     * @return HasMany<ContactEnquiry, $this>
     */
    public function enquiries(): HasMany
    {
        return $this->hasMany(ContactEnquiry::class)->latest();
    }

    /**
     * @return HasMany<DownloadLog, $this>
     */
    public function downloadLogs(): HasMany
    {
        return $this->hasMany(DownloadLog::class)->latest();
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        return $term === '' ? $query : $query->where(function (Builder $q) use ($term) {
            $q->where('email', 'like', "%{$term}%")->orWhere('name', 'like', "%{$term}%");
        });
    }

    /**
     * Customers have no password; the empty value keeps Laravel's remember-me cookie working.
     */
    public function getAuthPassword(): string
    {
        return '';
    }

    public function isBlocked(): bool
    {
        return $this->status === self::STATUS_BLOCKED;
    }

    public function displayName(): string
    {
        return $this->name ?: Str::before($this->email, '@');
    }

    /**
     * Issue a single-use sign-in token. Only its hash is stored; issuing a new
     * token invalidates any previous one.
     */
    public function issueLoginToken(int $minutes): string
    {
        $token = Str::random(64);

        $this->forceFill([
            'login_token_hash' => hash('sha256', $token),
            'login_token_expires_at' => now()->addMinutes($minutes),
        ])->save();

        return $token;
    }

    public function consumeLoginToken(string $token): bool
    {
        $valid = $this->login_token_hash !== null
            && $this->login_token_expires_at?->isFuture()
            && hash_equals($this->login_token_hash, hash('sha256', $token));

        if ($valid) {
            $this->forceFill([
                'login_token_hash' => null,
                'login_token_expires_at' => null,
                'last_login_at' => now(),
            ])->save();
        }

        return $valid;
    }

    public static function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }
}
