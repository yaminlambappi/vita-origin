<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partner extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'parent_partner_id', 'code', 'name', 'contact_person', 'partner_type',
        'email', 'phone', 'address', 'city', 'territory', 'distribution_capacity',
        'lead_time_days', 'tax_id', 'payment_terms', 'credit_limit', 'discount_percent',
        'price_tier', 'currency_code', 'is_approved', 'is_active', 'status',
        'outstanding_balance', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
            'is_active' => 'boolean',
            'credit_limit' => 'decimal:2',
            'discount_percent' => 'decimal:4',
            'outstanding_balance' => 'decimal:2',
            'meta' => 'array',
        ];
    }

    public function scopeDealers($query)
    {
        return $query->where('partner_type', 'dealer');
    }

    public function scopeDistributors($query)
    {
        return $query->where('partner_type', 'distributor');
    }

    public function parentDistributor()
    {
        return $this->belongsTo(self::class, 'parent_partner_id');
    }

    public function assignedDealers()
    {
        return $this->hasMany(self::class, 'parent_partner_id');
    }

    public function salesOrders()
    {
        return $this->hasMany(SalesOrder::class, 'customer_id');
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class, 'supplier_id');
    }

    public function scopeSuppliers($query)
    {
        return $query->where('partner_type', 'supplier');
    }

    public function scopeCustomers($query)
    {
        return $query->whereIn('partner_type', ['customer', 'distributor']);
    }
}
