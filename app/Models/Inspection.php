<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inspection extends Model
{
    protected $fillable = [
        'number', 'inspection_type', 'inspection_plan_id', 'lot_id', 'work_order_id',
        'goods_receipt_id', 'sales_return_id', 'status', 'sample_size', 'inspected_by',
        'reviewed_by', 'inspected_at', 'reviewed_at', 'notes', 'observations',
        'attachment_path',
    ];

    protected function casts(): array
    {
        return [
            'sample_size' => 'decimal:2',
            'inspected_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(InspectionPlan::class, 'inspection_plan_id');
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspected_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(Lot::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(InspectionResult::class);
    }
}
