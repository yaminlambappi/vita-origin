<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InspectionPlanParameter extends Model
{
    protected $fillable = [
        'inspection_plan_id', 'code', 'name', 'unit', 'min_value', 'max_value',
        'is_mandatory', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'min_value' => 'decimal:6',
            'max_value' => 'decimal:6',
            'is_mandatory' => 'boolean',
        ];
    }
}
