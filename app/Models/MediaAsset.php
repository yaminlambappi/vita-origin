<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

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

    public static function registerUpload(UploadedFile $file, string $disk, string $path, string $category, string $title, ?string $altText, ?array $usage): self
    {
        return self::query()->create([
            'uuid' => (string) Str::uuid(),
            'title' => $title,
            'alt_text' => $altText ?: $title,
            'file_name' => $file->getClientOriginalName(),
            'disk' => $disk,
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'category' => $category,
            'usage_map' => $usage,
            'uploaded_by' => auth()->id(),
        ]);
    }

    public function url(): string
    {
        if ($this->disk === 'assets') {
            return URL::temporarySignedRoute('storefront.hero-image', now()->addHours(2)->startOfHour(), ['mediaAsset' => $this->uuid], absolute: false);
        }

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
