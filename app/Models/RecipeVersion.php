<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecipeVersion extends Model
{
    protected $fillable = [
        'recipe_id', 'version_no', 'status', 'batch_size', 'batch_uom_id',
        'expected_yield_percent', 'effective_from', 'effective_to', 'approved_by',
        'approved_at', 'snapshot', 'change_notes',
    ];

    protected function casts(): array
    {
        return [
            'batch_size' => 'decimal:6',
            'expected_yield_percent' => 'decimal:4',
            'effective_from' => 'date',
            'effective_to' => 'date',
            'approved_at' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function components(): HasMany
    {
        return $this->hasMany(RecipeComponent::class);
    }

    public function batchUom(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasure::class, 'batch_uom_id');
    }
}
