<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Education;
use App\Models\PortfolioProfile;
use App\Models\PortfolioProject;
use App\Models\PortfolioSkill;
use App\Models\WorkExperience;
use App\Settings\GeneralSettings;
use App\Support\Seo;

class PortfolioController extends Controller
{
    public function index(GeneralSettings $store)
    {
        $profile = PortfolioProfile::current();
        abort_unless($profile->is_published, 404);

        $skills = PortfolioSkill::visible()->get()->groupBy('category');
        $experience = WorkExperience::published()->get();
        $education = Education::published()->get();
        $projects = PortfolioProject::published()->orderBy('sort_order')->get();

        $seo = Seo::make($profile->seo_title ?: $profile->name, $profile->seo_description ?: $profile->publicIntroduction())
            ->canonical(route('storefront.portfolio'))
            ->image($profile->photoUrl())
            ->type('profile')
            ->breadcrumbs([['Home', route('storefront.home')], ['Portfolio', route('storefront.portfolio')]])
            ->webpage()
            ->schema(array_filter([
                '@type' => 'Person',
                'name' => $profile->name,
                'jobTitle' => $profile->title,
                'email' => $profile->email,
                'url' => route('storefront.portfolio'),
                'image' => $profile->photoUrl(),
                'address' => $profile->location ? ['@type' => 'PostalAddress', 'addressLocality' => $profile->location] : null,
                'sameAs' => array_values(array_filter(array_column($profile->social_links ?? [], 'url'))) ?: null,
                'worksFor' => ['@type' => 'Organization', 'name' => $store->brand_name, 'url' => route('storefront.home')],
            ]));

        return view('storefront.portfolio.index', compact('profile', 'skills', 'experience', 'education', 'projects', 'seo'));
    }

    public function show(string $slug)
    {
        $project = PortfolioProject::published()->where('slug', $slug)->firstOrFail();
        $profile = PortfolioProfile::current();

        $seo = Seo::make($project->seo_title ?: $project->title, $project->seo_description ?: $project->summary)
            ->canonical($project->url())
            ->image($project->coverUrl())
            ->breadcrumbs([
                ['Home', route('storefront.home')],
                ['Portfolio', route('storefront.portfolio')],
                [$project->title, $project->url()],
            ])
            ->webpage()
            ->schema(array_filter([
                '@type' => 'CreativeWork',
                'name' => $project->title,
                'description' => $project->summary,
                'url' => $project->url(),
                'image' => $project->coverUrl(),
                'author' => $profile?->name ? ['@type' => 'Person', 'name' => $profile->name] : null,
                'keywords' => filled($project->stack) ? implode(', ', (array) $project->stack) : null,
            ]));

        return view('storefront.portfolio.show', compact('project', 'profile', 'seo'));
    }
}
