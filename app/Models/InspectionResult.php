<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InspectionResult extends Model
{
    protected $fillable = [
        'inspection_id', 'inspection_plan_parameter_id', 'parameter_code',
        'parameter_name', 'result_value', 'result_status', 'notes',
    ];
}
