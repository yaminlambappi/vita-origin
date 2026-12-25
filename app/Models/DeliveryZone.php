<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryZone extends Model
{
    protected $fillable = [
        'code', 'name', 'cities_covered', 'delivery_charge',
        'free_delivery_min_amount', 'estimated_days', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'delivery_charge' => 'decimal:2',
            'free_delivery_min_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function personnel(): HasMany
    {
        return $this->hasMany(DeliveryPersonnel::class, 'assigned_zone_id');
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'delivery_zone_id');
    }
}
