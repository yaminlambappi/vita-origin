<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MediaAsset extends Model
{
    protected $fillable = [
        'uuid', 'title', 'alt_text', 'file_name', 'disk', 'path',
        'mime_type', 'size', 'width', 'height', 'category',
        'usage_map', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'usage_map' => 'array',
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function url(): string
    {
        if (str_starts_with($this->path, 'http://') || str_starts_with($this->path, 'https://')) {
            return $this->path;
        }
        if (str_starts_with($this->path, 'liquid/') || str_starts_with($this->path, 'img/')) {
            return asset($this->path);
        }

        return Storage::disk($this->disk ?: 'public')->url($this->path);
    }

    public function isInUse(): bool
    {
        return ! empty($this->usage_map);
    }
}
