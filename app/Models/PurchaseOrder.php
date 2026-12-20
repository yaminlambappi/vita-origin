<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PurchaseOrder extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'number', 'organization_id', 'site_id', 'supplier_id', 'status', 'currency_code',
        'order_date', 'expected_date', 'requested_by', 'approved_by', 'approved_at',
        'idempotency_key', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'expected_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'supplier_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function statusBadge(): string
    {
        $map = [
            'draft' => 'secondary',
            'submitted' => 'info',
            'approved' => 'primary',
            'partially_received' => 'warning',
            'received' => 'success',
            'cancelled' => 'danger',
            'closed' => 'dark',
        ];
        $tone = $map[$this->status] ?? 'secondary';

        return '<span class="badge badge-light-' . $tone . '">' . e(str_replace('_', ' ', $this->status)) . '</span>';
    }
}
