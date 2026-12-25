<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkOrder extends Model
{
    protected $fillable = [
        'number', 'batch_number', 'site_id', 'recipe_version_id', 'output_item_id', 'warehouse_id',
        'status', 'planned_qty', 'completed_qty', 'scrap_qty', 'material_cost', 'packaging_cost',
        'overhead_cost', 'total_production_cost', 'unit_production_cost', 'uom_id', 'planned_start',
        'planned_end', 'started_at', 'completed_at', 'created_by', 'assigned_to', 'approved_by',
        'approved_at', 'recipe_snapshot', 'idempotency_key', 'notes', 'wastage_reason',
    ];

    protected function casts(): array
    {
        return [
            'planned_qty' => 'decimal:6',
            'completed_qty' => 'decimal:6',
            'scrap_qty' => 'decimal:6',
            'material_cost' => 'decimal:2',
            'packaging_cost' => 'decimal:2',
            'overhead_cost' => 'decimal:2',
            'total_production_cost' => 'decimal:2',
            'unit_production_cost' => 'decimal:4',
            'planned_start' => 'date',
            'planned_end' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'approved_at' => 'datetime',
            'recipe_snapshot' => 'array',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function uom(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class, 'uom_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function recipeVersion(): BelongsTo
    {
        return $this->belongsTo(RecipeVersion::class);
    }

    public function outputItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'output_item_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(WorkOrderIssue::class);
    }

    public function outputs(): HasMany
    {
        return $this->hasMany(WorkOrderOutput::class);
    }
}
