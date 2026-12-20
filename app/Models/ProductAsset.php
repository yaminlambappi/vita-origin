<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;

/**
 * @property int $id
 * @property int $product_id
 * @property int|null $product_version_id
 * @property string $type
 * @property string $title
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string|null $mime_type
 * @property int $size
 * @property string|null $checksum
 * @property bool $is_active
 * @property int $download_count
 * @property int $sort_order
 * @property int|null $uploaded_by
 */
class ProductAsset extends Model
{
    use HasFactory;

    public const TYPES = [
        'package' => 'Product package (ZIP)',
        'documentation' => 'Documentation',
        'installation_guide' => 'Installation guide',
        'resource' => 'Supporting resource',
        'changelog' => 'Changelog',
    ];

    protected $fillable = [
        'product_id', 'product_version_id', 'type', 'title', 'disk', 'path', 'original_name',
        'mime_type', 'size', 'checksum', 'is_active', 'download_count', 'sort_order', 'uploaded_by',
    ];

    protected $hidden = ['disk', 'path'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'size' => 'integer',
            'download_count' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductVersion, $this>
     */
    public function version(): BelongsTo
    {
        return $this->belongsTo(ProductVersion::class, 'product_version_id');
    }

    /**
     * @return HasMany<DownloadLog, $this>
     */
    public function downloadLogs(): HasMany
    {
        return $this->hasMany(DownloadLog::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->size, precision: 1);
    }

    protected static function booted(): void
    {
        static::deleted(function (ProductAsset $asset) {
            try {
                Storage::disk($asset->disk)->delete($asset->path);
            } catch (\Throwable $e) {
                Log::warning('Could not delete product asset file', ['asset_id' => $asset->id, 'error' => $e->getMessage()]);
            }
        });
    }
}
