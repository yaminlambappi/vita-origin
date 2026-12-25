<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    protected $fillable = [
        'number', 'tracking_number', 'sales_order_id', 'warehouse_id',
        'delivery_zone_id', 'delivery_personnel_id', 'status', 'delivery_status',
        'recipient_name', 'recipient_phone', 'delivery_address', 'dispatched_at',
        'scheduled_date', 'delivered_at', 'failed_at', 'failure_reason',
        'proof_of_delivery_notes', 'proof_of_delivery_path', 'cod_amount',
        'cod_collected', 'dispatched_by', 'idempotency_key', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'dispatched_at' => 'datetime',
            'scheduled_date' => 'date',
            'delivered_at' => 'datetime',
            'failed_at' => 'datetime',
            'cod_amount' => 'decimal:2',
            'cod_collected' => 'decimal:2',
        ];
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    public function deliveryPersonnel(): BelongsTo
    {
        return $this->belongsTo(DeliveryPersonnel::class, 'delivery_personnel_id');
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ShipmentLine::class);
    }
}
