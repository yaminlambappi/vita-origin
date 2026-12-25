<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SalesOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'number', 'organization_id', 'site_id', 'warehouse_id', 'delivery_zone_id',
        'customer_id', 'order_channel', 'status', 'payment_status', 'payment_method',
        'customer_name', 'customer_email', 'customer_phone', 'delivery_address',
        'delivery_city', 'currency_code', 'subtotal', 'discount_total', 'tax_total',
        'delivery_charge', 'grand_total', 'paid_total', 'order_date', 'requested_date',
        'created_by', 'confirmed_by', 'confirmed_at', 'cancelled_at', 'cancellation_reason',
        'idempotency_key', 'tracking_token', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'requested_date' => 'date',
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_total' => 'decimal:2',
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

    public function invoices(): HasMany
    {
        return $this->hasMany(SalesInvoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'customer_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalesOrderLine::class);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }
}
