<?php

namespace App\Models;

use App\Concerns\BuildsQueries;
use App\Services\FileUploadService;
use App\Traits\PermissionTrait;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id
 * @property string $name
 * @property string $userid Login ID
 * @property string|null $email
 * @property \Carbon\CarbonImmutable|null $email_verified_at
 * @property string|null $password
 * @property string|null $designation
 * @property string|null $remember_token
 * @property int|null $primary_role_id FK: roles - id
 * @property int|null $updated_by FK: users - id
 * @property int $is_password_changed 0 - Not changed, 1 - Changed
 * @property int|null $gender 1 - male, 2 - female, 3 - other
 * @property \Carbon\CarbonImmutable|null $dob
 * @property int $is_active
 * @property string|null $phone
 * @property string|null $photo
 * @property string|null $address
 * @property int $is_superuser
 * @property int $can_access_admin_panel
 * @property \Carbon\CarbonImmutable|null $last_login
 * @property string|null $last_update_state
 * @property \Carbon\CarbonImmutable|null $deleted_at
 * @property \Carbon\CarbonImmutable|null $created_at
 * @property \Carbon\CarbonImmutable|null $updated_at
 * @property-read float|null $age
 * @property-read string $gender_text
 * @property-read string $name_with_userid
 * @property-read string $photo_url
 * @property-read \App\Models\Role|null $role
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Role> $roles
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Laravel\Sanctum\PersonalAccessToken> $tokens
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User active()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User staff()
 *
 * @mixin \Eloquent
 */
class User extends Authenticatable
{
    use BuildsQueries;
    use HasApiTokens;
    use HasFactory;
    use Notifiable;
    use PermissionTrait;
    use SoftDeletes;

    protected $admin_roles = ['admin'];

    protected $appends = ['name_with_userid'];

    protected $fillable = [
        'name',
        'userid',
        'email',
        'gender',
        'dob',
        'designation',
        'is_active',
        'is_superuser',
        'primary_role_id',
        'phone',
        'photo',
        'address',
        'password',
        'last_login',
        'can_access_admin_panel',
        'updated_by',
        'is_password_changed',
        'last_update_state',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'is_superuser',
        'can_access_admin_panel',
        'deleted_at',
        'created_at',
        'updated_at',
        'updated_by',
        'email_verified_at',
        'last_update_state',
    ];

    public function isAdmin(): bool
    {
        if ($this->is_superuser) {
            return true;
        }

        $this->loadMissing('role');

        return in_array($this->role?->slug, $this->admin_roles);
    }

    public function scopeStaff($query)
    {
        return $query->where('is_superuser', 0);
    }

    public function getGenderTextAttribute()
    {
        return [
            1 => 'Male',
            2 => 'Female',
        ][$this->gender] ?? 'Other';
    }

    public function getAgeAttribute()
    {
        if (! $this->dob) {
            return;
        }
        $dob = Carbon::parse($this->dob);
        $now = Carbon::now();
        $years = $dob->diffInYears($now);
        $months = $dob->copy()->addYears($years)->diffInMonths($now);
        $age = $years + ($months / 12);

        return round($age, 2);
    }

    public function getPhotoUrlAttribute()
    {
        return FileUploadService::getFileUrl($this->attributes['photo'] ?? null);
    }

    public function getNameWithUseridAttribute()
    {
        return "{$this->name} ($this->userid)";
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user', 'user_id', 'role_id')
            ->withPivot('is_primary');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'primary_role_id', 'id');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login' => 'datetime:Y-m-d h:i a',
            'dob' => 'date:Y-m-d',
        ];
    }
}
