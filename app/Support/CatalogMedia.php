<?php

namespace App\Support;

use App\Services\Content\HomeHeroImages;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CatalogMedia
{
    public const FORM_FIELDS = ['media_files', 'media_descriptions', 'remove_media_files', 'cover_media'];

    public static function rules(): array
    {
        return [
            'media_files' => ['sometimes', 'array', 'max:20'],
            'media_files.*' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm', 'max:102400'],
            'media_descriptions' => ['sometimes', 'array'],
            'media_descriptions.*' => ['nullable', 'string', 'max:250'],
            'remove_media_files' => ['sometimes', 'array'],
            'remove_media_files.*' => ['required', 'string', 'max:36'],
            'cover_media' => ['nullable', 'string', 'max:36'],
        ];
    }

    public static function legacy(?string $path, ?string $type, ?string $description = null): array
    {
        if (! $path) {
            return [];
        }

        return [['id' => 'legacy', 'path' => $path, 'type' => $type ?: 'image/jpeg', 'description' => $description ?? '']];
    }

    public static function url(array $item): string
    {
        $path = ltrim((string) ($item['path'] ?? ''), '/');
        if ($path === '') {
            return '/img/logo.svg';
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        // Legacy covers can reference a bundled family bottle directly.
        if (preg_match('~^liquid/(water|electrolyte|juice)\.webp$~', $path, $match)) {
            return HomeHeroImages::url($match[1]);
        }
        if (str_starts_with($path, 'liquid/') || str_starts_with($path, 'img/')) {
            return '/' . $path;
        }
        if (str_starts_with($path, 'storage/')) {
            return '/' . $path;
        }
        if (config('filesystems.disks.public.driver') === 'local') {
            return '/storage/' . $path;
        }

        return Storage::disk('public')->url($path);
    }

    public static function isVideo(array $item): bool
    {
        return str_starts_with($item['type'], 'video/');
    }

    public static function store(array $files, string $directory): array
    {
        $uploads = [];
        try {
            foreach ($files as $file) {
                $type = $file->getMimeType();
                $path = $file->store($directory, 'public');
                if (! $path) {
                    throw ValidationException::withMessages(['media_files' => 'The upload could not be saved. Please try again.']);
                }

                $uploads[] = ['id' => (string) Str::uuid(), 'path' => $path, 'type' => $type, 'description' => ''];
            }
        } catch (Throwable $exception) {
            self::deleteRemoved($uploads, []);
            throw $exception;
        }

        return $uploads;
    }

    public static function updateItems(array $previous, array $data, array $uploads, bool $replaceLegacy = false): array
    {
        if ($replaceLegacy || ($data['remove_media'] ?? false)) {
            array_shift($previous);
        }

        $removals = $data['remove_media_files'] ?? [];
        $descriptions = $data['media_descriptions'] ?? [];
        $items = [];

        if ($replaceLegacy) {
            $replacement = array_shift($uploads);
            $replacement['description'] = $data['media_alt'] ?? '';
            $items[] = $replacement;
        }

        foreach ($previous as $item) {
            if (! in_array($item['id'], $removals, true)) {
                if (array_key_exists($item['id'], $descriptions)) {
                    $item['description'] = $descriptions[$item['id']] ?? '';
                }
                $items[] = $item;
            }
        }
        $items = [...$items, ...$uploads];

        $cover = array_search($data['cover_media'] ?? null, array_column($items, 'id'), true);
        if ($cover !== false) {
            $selected = array_splice($items, $cover, 1)[0];
            array_unshift($items, $selected);
        }
        if ($items !== [] && array_key_exists('media_alt', $data)) {
            $items[0]['description'] = $data['media_alt'] ?? '';
        }

        return $items;
    }

    public static function deleteRemoved(array $before, array $after): void
    {
        $paths = array_diff(array_column($before, 'path'), array_column($after, 'path'));
        if ($paths !== []) {
            Storage::disk('public')->delete(array_values($paths));
        }
    }
}
