<?php

namespace App\Support;

use App\Models\StudioOffer;
use App\Models\StudioSetting;
use Illuminate\Support\Facades\Storage;

class DemoGallery
{
    public static function clips(): array
    {
        $clips = [];
        foreach (StudioSetting::publicSettings()->page_sections['demos'] ?? [] as $clip) {
            if (! self::mediaAvailable($clip['video']) || ! self::mediaAvailable($clip['poster'])
                || (! empty($clip['captions']) && ! self::mediaAvailable($clip['captions']))) {
                continue;
            }
            $clips[] = [
                ...$clip,
                'category' => $clip['category'] ?? 'Web',
                'video_url' => url($clip['video']),
                'poster_url' => url($clip['poster']),
                'captions_url' => empty($clip['captions']) ? null : url($clip['captions']),
            ];
        }
        $disk = Storage::disk('public');
        $offers = StudioOffer::query()->where('is_published', true)->where('show_in_gallery', true)
            ->orderBy('sort_order')->orderBy('id')->get();
        foreach ($offers as $offer) {
            $video = collect($offer->mediaItems())->first(fn (array $item) => $item['type'] === 'video/mp4' && $disk->exists($item['path']));
            if ($video) {
                $clips[] = [
                    'title' => $offer->title, 'description' => $video['description'] ?: $offer->summary,
                    'category' => $offer->demo_category, 'offer' => $offer->slug,
                    'duration' => $offer->clip_duration, 'orientation' => $offer->orientation,
                    'video_url' => CatalogMedia::url($video), 'poster_url' => $offer->posterUrl(),
                ];
            }
        }

        return $clips;
    }

    private static function mediaAvailable(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL)) {
            return in_array(strtolower(parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
        }
        $path = ltrim(rawurldecode(parse_url($url, PHP_URL_PATH) ?? ''), '/');
        if ($path === '' || str_contains($path, '\\') || array_intersect(explode('/', $path), ['', '.', '..'])) {
            return false;
        }
        if (str_starts_with($path, 'storage/')) {
            return Storage::disk('public')->fileExists(substr($path, strlen('storage/')));
        }

        return is_file(public_path($path));
    }
}
