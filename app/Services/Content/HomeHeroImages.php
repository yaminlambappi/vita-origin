<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\MediaAsset;
use App\Models\StudioSetting;
use Illuminate\Support\Facades\Storage;

final class HomeHeroImages
{
    private array $uploads = [];

    public static function rules(): array
    {
        $rules = [];
        foreach (array_keys(require base_path('client/vita-origin/design/chapters.php')) as $family) {
            $field = "hero_{$family}_image";
            $rules[$field] = ['nullable', 'image', 'mimes:png,webp', 'max:8192', 'dimensions:max_width=4096,max_height=4096', "prohibited_if:remove_{$field},1"];
            $rules[$field . '_alt'] = ['nullable', 'string', 'max:255'];
            $rules['remove_' . $field] = ['sometimes', 'boolean'];
        }

        return $rules;
    }

    // Keep signed URLs on this request only. The editor resolves drafts separately.
    public static function published(?StudioSetting $studio = null): array
    {
        $attributes = request()->attributes;
        if (! $attributes->has(self::class)) {
            $studio ??= StudioSetting::publicSettings();
            $attributes->set(self::class, self::resolve($studio->page_sections['home_hero_images'] ?? []));
        }

        return $attributes->get(self::class);
    }

    public static function url(string $family): string
    {
        return self::published()[$family]['url'] ?? asset('liquid/' . $family . '.webp');
    }

    public static function resolve(array $images): array
    {
        if (! $images) {
            return [];
        }

        $assets = MediaAsset::query()->where('disk', 'assets')
            ->whereIn('uuid', array_column($images, 'uuid'))->get()->keyBy('uuid');

        $resolved = [];
        foreach ($images as $family => $image) {
            $asset = $assets->get($image['uuid']);
            if ($asset && Storage::disk('assets')->exists($asset->path)) {
                $resolved[$family] = ['url' => $asset->url(), 'alt' => $image['alt'] ?? null];
            }
        }

        return $resolved;
    }

    public function update(array $images, array $data): array
    {
        foreach (require base_path('client/vita-origin/design/chapters.php') as $family => $chapter) {
            $field = "hero_{$family}_image";
            if ($data['remove_' . $field] ?? false) {
                unset($images[$family]);

                continue;
            }

            if ($file = $data[$field] ?? null) {
                $path = $file->store('cms-media/hero', 'assets');
                $this->uploads[] = $path;
                $asset = MediaAsset::registerUpload(
                    $file, 'assets', $path, 'page', $chapter['label'] . ' hero bottle',
                    $data[$field . '_alt'] ?? null, ['page' => 'home', 'family' => $family],
                );
                $images[$family] = ['uuid' => $asset->uuid];
            }
            if (isset($images[$family]) && array_key_exists($field . '_alt', $data)) {
                $images[$family]['alt'] = $data[$field . '_alt'];
            }
        }

        return $images;
    }

    // A database rollback cannot remove files written during this save.
    public function discardUploads(): void
    {
        foreach ($this->uploads as $path) {
            Storage::disk('assets')->delete($path);
        }
    }
}
