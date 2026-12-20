<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentSequence extends Model
{
    protected $fillable = ['key', 'prefix', 'next_number', 'pad_length'];

    protected function casts(): array
    {
        return [
            'next_number' => 'integer',
            'pad_length' => 'integer',
        ];
    }
}
