<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkOrder extends Model
{
    protected $fillable = [
        'number', 'site_id', 'recipe_version_id', 'output_item_id', 'warehouse_id',
        'status', 'planned_qty', 'completed_qty', 'scrap_qty', 'uom_id', 'planned_start',
        'planned_end', 'started_at', 'completed_at', 'created_by', 'approved_by',
        'approved_at', 'recipe_snapshot', 'idempotency_key', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'planned_qty' => 'decimal:6',
            'completed_qty' => 'decimal:6',
            'scrap_qty' => 'decimal:6',
            'planned_start' => 'date',
            'planned_end' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'approved_at' => 'datetime',
            'recipe_snapshot' => 'array',
        ];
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
