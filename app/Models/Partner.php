<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partner extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'name', 'partner_type', 'email', 'phone', 'tax_id', 'payment_terms',
        'credit_limit', 'currency_code', 'is_approved', 'is_active', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
            'is_active' => 'boolean',
            'credit_limit' => 'decimal:2',
            'meta' => 'array',
        ];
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
