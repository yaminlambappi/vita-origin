<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\StudioSetting;
use App\Support\Markdown;
use App\Support\Seo;

class FaqController extends Controller
{
    public function index()
    {
        $faqs = Faq::published()->ordered()->get();
        $groups = collect(Faq::GROUPS)->map(fn ($label, $key) => ['label' => $label, 'items' => $faqs->where('group', $key)->values()])
            ->filter(fn ($group) => $group['items']->isNotEmpty());

        $copy = StudioSetting::publicCopy();
        $seo = Seo::make($copy['faq_page_title'], $copy['faq_seo_description'])
            ->canonical(route('storefront.faq'))
            ->breadcrumbs([['Home', route('storefront.home')], ['FAQ', route('storefront.faq')]])
            ->webpage();

        $answers = $faqs->pluck('answer', 'question');
        $seo->schema([
            '@type' => 'FAQPage',
            'mainEntity' => $answers->map(fn ($answer, $question) => [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => Markdown::plain($answer, 1000)],
            ])->values()->all(),
        ]);

        return view('storefront.faq', compact('groups', 'seo'));
    }
}
