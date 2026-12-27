<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\MediaAsset;
use App\Models\ServiceCategory;
use App\Models\StudioSetting;
use App\Services\Content\HomeHeroImages;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\Seo;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index(SeoSettings $seoSettings, GeneralSettings $store)
    {
        $studio = StudioSetting::publicSettings();

        $serviceCategories = ServiceCategory::published()->orderBy('sort_order')
            ->with(['services' => fn ($query) => $query->published()->orderBy('sort_order')])
            ->get()
            ->filter(fn ($category) => $category->services->isNotEmpty());
        $heroImages = HomeHeroImages::resolve($studio->page_sections['home_hero_images'] ?? []);
        $art = require base_path('client/vita-origin/design/chapters.php');
        if (! empty($studio->page_sections['home_chapters']) && is_array($studio->page_sections['home_chapters'])) {
            foreach ($studio->page_sections['home_chapters'] as $family => $overrides) {
                if (isset($art[$family]) && is_array($overrides)) {
                    $art[$family] = array_replace($art[$family], array_filter($overrides, fn ($v) => $v !== null && $v !== ''));
                }
            }
        }
        $chapters = $serviceCategories->whereIn('slug', array_keys($art))->values();

        $logo = Seo::organizationLogoUrl($store->logoUrl());
        $seo = Seo::make($studio->seo_title, $studio->seo_description ?: $seoSettings->default_description)
            ->canonical(route('storefront.home'))
            ->image($seoSettings->og_image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($seoSettings->og_image_path) : null)
            ->breadcrumbs([['Home', route('storefront.home')]])
            ->webpage()
            ->schema(array_filter([
                '@type' => 'Organization',
                'name' => $store->brand_name,
                'description' => $studio->seo_description,
                'url' => route('storefront.home'),
                'logo' => $logo ? ['@type' => 'ImageObject', 'url' => $logo] : null,
                'email' => str_ends_with((string) $store->contact_email, '.local') ? null : $store->contact_email,
                'telephone' => $store->phone,
                'address' => $store->address ? ['@type' => 'PostalAddress', 'streetAddress' => $store->address] : null,
                'sameAs' => array_values(array_filter($store->social_links ?: [])) ?: null,
            ]))
            ->schema([
                '@type' => 'WebSite',
                'name' => $store->brand_name,
                'url' => route('storefront.home'),
                'publisher' => ['@type' => 'Organization', 'name' => $store->brand_name, 'url' => route('storefront.home')],
            ]);

        return view('storefront.home', compact('heroImages', 'studio', 'seo', 'serviceCategories', 'art', 'chapters'));
    }

    public function heroImage(MediaAsset $mediaAsset)
    {
        abort_unless($mediaAsset->disk === 'assets' && str_starts_with($mediaAsset->path, 'cms-media/hero/'), 404);
        $disk = Storage::disk('assets');
        abort_unless($disk->exists($mediaAsset->path), 404);

        return $disk->response($mediaAsset->path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    public function preview()
    {
        abort_unless(app()->environment('local', 'testing'), 404);

        return view('admin.component-preview', ['previewUrl' => route('storefront.home')]);
    }
}
