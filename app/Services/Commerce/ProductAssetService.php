<?php

namespace App\Services\Commerce;

use App\Models\Product;
use App\Models\ProductAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stores paid product files on a private disk under random names and serves
 * them only through authorised downloads.
 */
class ProductAssetService
{
    public const ALLOWED_EXTENSIONS = [
        'zip', 'pdf', 'md', 'txt', 'csv', 'json', 'epub', 'docx', 'xlsx', 'pptx',
        'fig', 'sketch', 'xd', 'psd', 'ai', 'png', 'jpg', 'jpeg', 'webp',
    ];

    /** Detected content types that are never accepted, whatever the extension. */
    public const BLOCKED_MIME_TYPES = [
        'application/x-php', 'text/x-php', 'application/x-httpd-php', 'application/x-sh', 'text/x-shellscript',
        'application/x-executable', 'application/x-elf', 'application/x-msdownload', 'application/x-dosexec',
        'application/x-msdos-program', 'application/vnd.microsoft.portable-executable', 'application/java-archive',
        'text/html', 'application/xhtml+xml', 'image/svg+xml', 'application/javascript', 'text/javascript',
    ];

    public const MAX_UPLOAD_KB = 512000;

    public function disk(): string
    {
        return (string) config('filesystems.assets_disk', 'assets');
    }

    public function store(Product $product, UploadedFile $file, array $attributes, ?int $userId): ProductAsset
    {
        [$path, $meta] = $this->putFile($product, $file);

        return $product->assets()->create($attributes + $meta + [
            'disk' => $this->disk(),
            'path' => $path,
            'uploaded_by' => $userId,
        ]);
    }

    /**
     * Replace the file behind an existing asset. The old file is removed only
     * after the new one is stored and the record updated.
     */
    public function replace(ProductAsset $asset, UploadedFile $file): ProductAsset
    {
        $oldDisk = $asset->disk;
        $oldPath = $asset->path;

        [$path, $meta] = $this->putFile($asset->product, $file);
        $asset->fill($meta + ['disk' => $this->disk(), 'path' => $path])->save();

        if ($oldPath !== $path) {
            Storage::disk($oldDisk)->delete($oldPath);
        }

        return $asset;
    }

    public function downloadResponse(ProductAsset $asset): Response
    {
        $disk = Storage::disk($asset->disk);
        $filename = Str::ascii($asset->original_name) ?: 'download';

        // Cloud disks hand out short-lived signed URLs; local private files are streamed through PHP.
        if (config("filesystems.disks.{$asset->disk}.driver") !== 'local' && $disk->providesTemporaryUrls()) {
            $url = $disk->temporaryUrl($asset->path, now()->addMinutes((int) config('filesystems.download_url_ttl', 5)), [
                'responseDisposition' => 'attachment; filename="' . addcslashes($filename, '"\\') . '"',
                'ResponseContentDisposition' => 'attachment; filename="' . addcslashes($filename, '"\\') . '"',
            ]);

            return redirect()->away($url);
        }

        return $disk->download($asset->path, $filename, [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function putFile(Product $product, UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = 'products/' . $product->id . '/' . Str::uuid() . '.' . $extension;

        $stream = fopen($file->getRealPath(), 'rb');
        try {
            Storage::disk($this->disk())->put($path, $stream, ['visibility' => 'private']);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        return [$path, [
            'original_name' => Str::limit(basename($file->getClientOriginalName()), 250, ''),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
        ]];
    }
}
