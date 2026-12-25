<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryPersonnel extends Model
{
    protected $table = 'delivery_personnel';

    protected $fillable = [
        'code', 'name', 'phone', 'email', 'vehicle_type',
        'vehicle_number', 'license_number', 'assigned_zone_id',
        'status', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class, 'assigned_zone_id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'delivery_personnel_id');
    }
}
