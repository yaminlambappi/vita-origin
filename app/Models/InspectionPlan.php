<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InspectionPlan extends Model
{
    protected $fillable = ['code', 'name', 'applies_to', 'is_active', 'notes'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parameters(): HasMany
    {
        return $this->hasMany(InspectionPlanParameter::class);
    }
}
