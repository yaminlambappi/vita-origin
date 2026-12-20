<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\StudioSetting;
use App\Support\DemoGallery;
use App\Support\Seo;
use Illuminate\View\View;

class DemoController extends Controller
{
    public function __invoke(\Illuminate\Http\Request $request): View
    {
        $clips = DemoGallery::clips();
        $categories = array_values(array_unique(array_column($clips, 'category')));
        $requested = $request->query('category');
        $category = is_string($requested) && $requested !== '' ? $requested : null;
        $filtered = $category ? array_filter($clips, fn ($clip) => $clip['category'] === $category) : $clips;
        $copy = StudioSetting::publicCopy();
        $seo = Seo::make($copy['demos_title'], $copy['demos_seo_description'])
            ->canonical(route('storefront.demos'))
            ->noindex($clips === [])
            ->breadcrumbs([['Home', route('storefront.home')], [$copy['demos_title'], route('storefront.demos')]])
            ->webpage();

        if ($clips !== []) {
            $seo->schema([
                '@type' => 'CollectionPage',
                'name' => $copy['demos_title'],
                'description' => $copy['demos_seo_description'],
                'url' => route('storefront.demos'),
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => collect(array_values($filtered))->map(fn ($clip, $index) => [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $clip['title'] ?? $clip['label'] ?? 'Demo',
                    ])->all(),
                ],
            ]);
        }

        return view('storefront.demos.index', compact('clips', 'filtered', 'category', 'categories', 'seo'));
    }
}
