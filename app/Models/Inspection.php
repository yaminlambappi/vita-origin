<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inspection extends Model
{
    protected $fillable = [
        'number', 'inspection_plan_id', 'lot_id', 'status', 'inspected_by',
        'reviewed_by', 'inspected_at', 'reviewed_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'inspected_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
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
