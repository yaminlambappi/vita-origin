<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentVersion extends Model
{
    protected $fillable = ['key', 'version', 'content_hash', 'seeded_at'];

    protected function casts(): array
    {
        return ['seeded_at' => 'datetime'];
    }
}
