<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\StudioSetting;
use App\Support\Markdown;
use App\Support\Seo;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(config('storefront_launch.insights_enabled'), 404);

        $search = trim($request->string('q')->limit(150, '')->toString());
        $posts = Post::published()->with(['media', 'author:id,name'])
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->whereLike('title', '%' . $search . '%')->orWhereLike('excerpt', '%' . $search . '%')))
            ->latest('published_at')->paginate(9)->withQueryString();

        $copy = StudioSetting::publicCopy();
        $seo = Seo::make($copy['journal_seo_title'], $copy['journal_seo_description'])
            ->canonical(route('storefront.blog.index'))
            ->noindex($posts->currentPage() > 1 || $search !== '')
            ->breadcrumbs([['Home', route('storefront.home')], [$copy['journal_seo_title'], route('storefront.blog.index')]])
            ->webpage();

        return view('storefront.blog.index', compact('posts', 'seo', 'search'));
    }

    public function show(string $slug)
    {
        abort_unless(config('storefront_launch.insights_enabled'), 404);

        $post = Post::where('slug', $slug)->with(['media', 'author:id,name'])->firstOrFail();
        $preview = ! $post->isPublished();
        abort_if($preview && ! auth('web')->check(), 404);

        $cover = $post->getFirstMedia('cover');
        $description = $post->meta_description ?: ($post->excerpt ?: Markdown::plain($post->body));
        $logo = Seo::organizationLogoUrl(app(\App\Settings\GeneralSettings::class)->logoUrl());
        $publisher = array_filter([
            '@type' => 'Organization',
            'name' => config('app.name'),
            'logo' => $logo ? ['@type' => 'ImageObject', 'url' => $logo] : null,
        ]);

        $seo = Seo::make($post->meta_title ?: $post->title, $description)
            ->canonical($post->url())
            ->image($cover ? ($cover->hasGeneratedConversion('og') ? $cover->getUrl('og') : $cover->getUrl()) : null)
            ->type('article')
            ->noindex($preview)
            ->breadcrumbs([['Home', route('storefront.home')], ['Journal', route('storefront.blog.index')], [$post->title, $post->url()]])
            ->webpage()
            ->schema(array_filter([
                '@type' => 'Article',
                'headline' => $post->title,
                'description' => Markdown::plain($description, 300),
                'image' => $cover?->getUrl(),
                'datePublished' => $post->published_at?->toIso8601String(),
                'dateModified' => $post->updated_at?->toIso8601String(),
                'author' => $post->author ? ['@type' => 'Person', 'name' => $post->author->name] : ['@type' => 'Organization', 'name' => config('app.name')],
                'publisher' => $publisher,
                'mainEntityOfPage' => $post->url(),
            ]));

        $related = Post::published()->whereKeyNot($post->id)->with('media')->latest('published_at')->limit(3)->get();

        return view('storefront.blog.show', compact('post', 'seo', 'related', 'preview'));
    }
}
