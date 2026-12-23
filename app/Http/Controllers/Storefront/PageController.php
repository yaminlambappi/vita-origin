<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PortfolioProfile;
use App\Support\Markdown;
use App\Support\Seo;

class PageController extends Controller
{
    public function show(string $slug)
    {
        $page = Page::where('slug', $slug)->firstOrFail();
        $preview = ! $page->is_published;
        abort_if($preview && ! auth('web')->check(), 404);

        $seo = Seo::make($page->meta_title ?: $page->title, $page->meta_description ?: ($page->summary ?: Markdown::plain($page->body)))
            ->canonical($page->url())
            ->noindex($preview)
            ->breadcrumbs([['Home', route('storefront.home')], [$page->title, $page->url()]])
            ->webpage();

        $studio = in_array($slug, ['about', 'how-we-work'], true) ? \App\Models\StudioSetting::query()->first() : null;
        $skills = $slug === 'about' && ($studio->show_skills ?? true)
            ? \App\Models\PortfolioSkill::visible()->get()->groupBy('category')
            : collect();
        $profile = $slug === 'about' ? PortfolioProfile::query()->where('is_published', true)->first() : null;
        $serviceCategories = $slug === 'about'
            ? \App\Models\ServiceCategory::published()->orderBy('sort_order')
                ->with(['services' => fn ($q) => $q->published()->orderBy('sort_order')])
                ->get()
                ->filter(fn ($category) => $category->services->isNotEmpty())
                ->values()
            : collect();

        $view = match ($slug) {
            'about' => 'storefront.pages.about',
            'how-we-work' => 'storefront.pages.how-we-work',
            default => 'storefront.pages.show',
        };

        return view($view, compact('page', 'seo', 'preview', 'studio', 'skills', 'profile', 'serviceCategories'));
    }
}
