<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublicUpload
{
    public static function store(?UploadedFile $file, string $directory, ?string $previous = null): ?string
    {
        if (! $file) {
            return $previous;
        }

        $path = $file->storeAs($directory, Str::uuid() . '.' . strtolower($file->getClientOriginalExtension() ?: 'bin'), 'public');

        if ($previous) {
            Storage::disk('public')->delete($previous);
        }

        return $path;
    }
}
