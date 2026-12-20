<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudioSettingRequest;
use App\Models\StudioSetting;
use App\Services\Content\StorefrontContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class StudioSettingController extends Controller
{
    public function edit()
    {
        return view('agency.admin.settings', [
            'studio' => StudioSetting::current(),
            'copyFields' => StorefrontContent::launchDefaults()['studio']['page_copy'],
        ]);
    }

    public function update(StudioSettingRequest $request): RedirectResponse
    {
        $data = $request->payload();
        $upload = $request->file('hero_video');
        $storedPaths = [];
        try {
            if ($upload) {
                $data['hero_video_path'] = $upload->store('studio/hero', 'public');
                if (! $data['hero_video_path']) {
                    throw ValidationException::withMessages(['hero_video' => 'The video could not be saved. Please try again.']);
                }
                $storedPaths[] = $data['hero_video_path'];
            } elseif ($request->boolean('reset_hero_video')) {
                $data['hero_video_path'] = null;
            }

            $this->storeImageUploads($request, $data, $storedPaths);

            $previous = DB::transaction(function () use ($data) {
                $studio = StudioSetting::query()->lockForUpdate()->firstOrFail();
                $previousVideo = $studio->hero_video_path;
                $previousImages = $this->studioImagePaths($studio->page_copy ?? [], $studio->page_sections ?? []);
                foreach (['page_copy', 'page_sections'] as $field) {
                    if (array_key_exists($field, $data)) {
                        $data[$field] = array_replace($studio->$field ?? [], $data[$field]);
                    }
                }
                $studio->update($data);

                return [
                    'video' => $previousVideo,
                    'images' => $previousImages,
                    'saved_video' => $studio->hero_video_path,
                    'saved_images' => $this->studioImagePaths($studio->page_copy ?? [], $studio->page_sections ?? []),
                ];
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $exception;
        }

        if ($previous['video'] && array_key_exists('hero_video_path', $data) && $previous['video'] !== $previous['saved_video']) {
            Storage::disk('public')->delete($previous['video']);
        }
        foreach (array_diff($previous['images'], $previous['saved_images']) as $path) {
            Storage::disk('public')->delete($path);
        }

        flash()->success('Homepage settings saved.');

        return back();
    }

    private function storeImageUploads(StudioSettingRequest $request, array &$data, array &$storedPaths): void
    {
        foreach (StudioSetting::PAGE_COPY_IMAGE_FIELDS as $field) {
            $file = $request->file("page_copy_uploads.{$field}");
            if (! $file) {
                continue;
            }

            $path = $this->storeImage($file, "page_copy_uploads.{$field}", $storedPaths);
            $data['page_copy'][$field] = Storage::disk('public')->url($path);
        }

        foreach (StudioSetting::SECTION_IMAGE_FIELDS as $section => $fields) {
            $targetIndex = 0;
            $items = $request->input("page_sections.{$section}", []);
            if (! is_array($items)) {
                continue;
            }

            foreach ($items as $sourceIndex => $item) {
                foreach ($fields as $field) {
                    $file = $request->file("page_section_uploads.{$section}.{$sourceIndex}.{$field}");
                    if (! $file) {
                        continue;
                    }

                    $path = $this->storeImage($file, "page_section_uploads.{$section}.{$sourceIndex}.{$field}", $storedPaths);
                    $data['page_sections'][$section][$targetIndex][$field] = Storage::disk('public')->url($path);
                }
                $targetIndex++;
            }
        }
    }

    private function storeImage(UploadedFile $file, string $attribute, array &$storedPaths): string
    {
        $path = $file->store('studio-content/images', 'public');
        if (! $path) {
            throw ValidationException::withMessages([$attribute => 'The image could not be saved. Please try again.']);
        }

        $storedPaths[] = $path;

        return $path;
    }

    private function studioImagePaths(array $copy, array $sections): array
    {
        $values = [];
        foreach (StudioSetting::PAGE_COPY_IMAGE_FIELDS as $field) {
            $values[] = $copy[$field] ?? null;
        }
        foreach (StudioSetting::SECTION_IMAGE_FIELDS as $section => $fields) {
            foreach ($sections[$section] ?? [] as $item) {
                foreach ($fields as $field) {
                    $values[] = is_array($item) ? ($item[$field] ?? null) : null;
                }
            }
        }

        return array_values(array_unique(array_filter(array_map(
            fn ($value) => $this->managedImagePath($value),
            $values,
        ))));
    }

    private function managedImagePath(mixed $value): ?string
    {
        if (! is_string($value) || ! filled($value)) {
            return null;
        }

        $diskUrl = parse_url(Storage::disk('public')->url('studio-content/images/'));
        $imageUrl = parse_url($value);
        if (! is_array($diskUrl) || ! is_array($imageUrl)
            || ($diskUrl['host'] ?? null) !== ($imageUrl['host'] ?? null)
            || ($diskUrl['port'] ?? null) !== ($imageUrl['port'] ?? null)) {
            return null;
        }

        $prefix = rtrim($diskUrl['path'] ?? '', '/') . '/';
        $imagePath = $imageUrl['path'] ?? '';
        if (! str_starts_with($imagePath, $prefix)) {
            return null;
        }

        $filename = substr($imagePath, strlen($prefix));
        if (! preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]*\z/', $filename)) {
            return null;
        }

        return 'studio-content/images/' . $filename;
    }
}
