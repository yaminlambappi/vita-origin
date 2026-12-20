<?php

namespace App\Http\Controllers\Storefront;

use App\Settings\GeneralSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class StudioMarkController
{
    public function __invoke(Request $request, GeneralSettings $settings, string $version): Response
    {
        $path = $settings->logo_path;
        abort_unless($path && hash('sha256', $path) === $version, 404);

        $disk = Storage::disk('public');
        if (! extension_loaded('gd')) {
            return redirect()->away($disk->url($path));
        }

        // Uploaded logos have unique paths. Cache an alpha-preserving derivative
        // for the small wordmarks, including logos uploaded before this design.
        $thumbnail = Cache::remember('studio:mark:' . $version, now()->addWeek(), function () use ($disk, $path) {
            $contents = $disk->get($path);
            $source = $contents ? @imagecreatefromstring($contents) : false;
            if (! $source) {
                return;
            }

            $ratio = min(1, 112 / max(imagesx($source), imagesy($source)));
            $width = max(1, (int) round(imagesx($source) * $ratio));
            $height = max(1, (int) round(imagesy($source) * $ratio));
            $image = imagecreatetruecolor($width, $height);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
            ob_start();
            imagepng($image);

            return base64_encode(ob_get_clean());
        });

        if (! $thumbnail) {
            return redirect()->away($disk->url($path));
        }

        $response = response(base64_decode($thumbnail), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ])->setEtag($version);
        $response->isNotModified($request);

        return $response;
    }
}
