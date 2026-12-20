<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Page;
use App\Models\PortfolioProfile;
use App\Models\PortfolioProject;
use App\Models\Post;
use App\Models\Service;
use App\Models\StudioSetting;
use App\Settings\GeneralSettings;
use App\Support\DemoGallery;
use App\Support\OfferCatalog;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = Cache::remember('storefront:sitemap-pages', now()->addHour(), function () {
            $urls = collect([
                ['loc' => route('storefront.home'), 'priority' => '1.0', 'changefreq' => 'weekly'],
                ['loc' => route('storefront.contact'), 'priority' => '0.4', 'changefreq' => 'monthly'],
                ['loc' => route('storefront.inquiry'), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ]);

            $add = fn ($items, string $priority, string $changefreq = 'weekly') => $items->each(fn ($item) => $urls->push([
                'loc' => $item->url(),
                'lastmod' => $item->updated_at?->toAtomString(),
                'priority' => $priority,
                'changefreq' => $changefreq,
            ]));

            $add(Page::published()->get(['id', 'slug', 'updated_at']), '0.4', 'monthly');

            // Exclude redirecting services so the sitemap only lists canonical destinations.
            $services = Service::published()
                ->where(fn ($query) => $query->whereNull('redirect_to')->orWhere('redirect_to', ''))
                ->get(['id', 'slug', 'updated_at']);
            if ($services->isNotEmpty()) {
                $urls->push(['loc' => route('storefront.services.index'), 'priority' => '0.8', 'changefreq' => 'weekly']);
                $add($services, '0.8');
            }
            if (PortfolioProfile::query()->where('is_published', true)->exists()) {
                $urls->push(['loc' => route('storefront.portfolio'), 'priority' => '0.7', 'changefreq' => 'weekly']);
                $add(PortfolioProject::published()->get(['id', 'slug', 'updated_at']), '0.7');
            }

            return $urls->all();
        });

        // Feature-flagged and frequently edited surfaces stay outside the long cache.
        if (config('storefront_launch.insights_enabled')) {
            $posts = Post::published()->get(['slug', 'updated_at']);
            if ($posts->isNotEmpty()) {
                $urls[] = ['loc' => route('storefront.blog.index'), 'priority' => '0.6', 'changefreq' => 'weekly'];
                foreach ($posts as $post) {
                    $urls[] = [
                        'loc' => $post->url(),
                        'priority' => '0.6',
                        'changefreq' => 'monthly',
                        'lastmod' => $post->updated_at?->toAtomString(),
                    ];
                }
            }
        }

        if (Faq::published()->exists()) {
            $urls[] = ['loc' => route('storefront.faq'), 'priority' => '0.5', 'changefreq' => 'monthly'];
        }

        $offers = OfferCatalog::pages();
        if ($offers !== []) {
            $urls[] = ['loc' => route('storefront.offers.index'), 'priority' => '0.9', 'changefreq' => 'weekly'];
        }
        foreach (array_keys($offers) as $slug) {
            $urls[] = ['loc' => route('storefront.offers.show', $slug), 'priority' => '0.8', 'changefreq' => 'weekly'];
        }

        if (DemoGallery::clips() !== []) {
            $urls[] = ['loc' => route('storefront.demos'), 'priority' => '0.6', 'changefreq' => 'weekly'];
        }

        $xml = view('storefront.sitemap', ['urls' => $urls])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $private = [
            'Disallow: /admin',
            'Disallow: /account',
            'Disallow: /checkout',
            'Disallow: /thank-you',
            'Disallow: /login',
            'Disallow: /webhooks',
            'Disallow: /newsletter',
            'Disallow: /assistant/',
            'Disallow: /portfolio/resume',
        ];

        $lines = app()->isProduction()
            ? array_merge(
                ['User-agent: *', 'Allow: /'],
                $private,
                [
                    '',
                    '# Allow major AI assistants to read public pages; block aggressive scrapers.',
                    'User-agent: GPTBot',
                    'Allow: /',
                    ...$private,
                    '',
                    'User-agent: ClaudeBot',
                    'Allow: /',
                    ...$private,
                    '',
                    'User-agent: Google-Extended',
                    'Allow: /',
                    ...$private,
                    '',
                    'User-agent: PerplexityBot',
                    'Allow: /',
                    ...$private,
                    '',
                    'User-agent: Bytespider',
                    'Disallow: /',
                    '',
                    'User-agent: CCBot',
                    'Disallow: /',
                    '',
                    'Sitemap: ' . route('storefront.sitemap'),
                    'LLMs-Txt: ' . route('storefront.llms'),
                ],
            )
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines) . "\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function llms(GeneralSettings $store): Response
    {
        $studio = StudioSetting::publicSettings();
        $description = $studio?->seo_description
            ?: ($studio?->intro ?: ($store->tagline ?: 'Software and AI studio.'));
        $services = Service::published()->orderBy('sort_order')->get(['name', 'slug', 'summary']);
        $offers = OfferCatalog::pages();

        $plain = fn (?string $text): string => trim(preg_replace('/\s+/', ' ', strip_tags((string) $text)));

        $lines = [
            '# ' . $store->brand_name,
            '',
            '> ' . $plain($description),
            '',
            $store->tagline ?: null,
            '',
            '## About',
            '',
            $plain($studio?->intro ?: $description),
            '',
            '## Primary pages',
            '',
            '- [Home](' . route('storefront.home') . '): Studio overview',
            '- [Services](' . route('storefront.services.index') . '): AI development, custom software, automation',
            '- [Offers](' . route('storefront.offers.index') . '): Packaged studio engagements',
            '- [Contact](' . route('storefront.contact') . '): Get in touch',
            '- [Book a call](' . route('storefront.inquiry') . '): Project inquiry',
        ];

        if (PortfolioProfile::query()->where('is_published', true)->exists()) {
            $lines[] = '- [Portfolio](' . route('storefront.portfolio') . '): Selected work';
        }
        if (Faq::published()->exists()) {
            $lines[] = '- [FAQ](' . route('storefront.faq') . '): Common questions';
        }
        if (config('storefront_launch.insights_enabled') && Post::published()->exists()) {
            $lines[] = '- [Journal](' . route('storefront.blog.index') . '): Articles and notes';
        }

        if ($services->isNotEmpty()) {
            $lines[] = '';
            $lines[] = '## Services';
            $lines[] = '';
            foreach ($services as $service) {
                $summary = $plain($service->summary);
                $lines[] = '- [' . $service->name . '](' . $service->url() . ')' . ($summary !== '' ? ': ' . $summary : '');
            }
        }

        if ($offers !== []) {
            $lines[] = '';
            $lines[] = '## Offers';
            $lines[] = '';
            foreach ($offers as $slug => $offer) {
                $summary = $plain($offer['summary'] ?? '');
                $lines[] = '- [' . $offer['title'] . '](' . route('storefront.offers.show', $slug) . ')' . ($summary !== '' ? ': ' . $summary : '');
            }
        }

        $contact = array_filter([
            $store->contact_email ? 'Email: ' . $store->contact_email : null,
            $store->phone ? 'Phone: ' . $store->phone : null,
            $store->address ? 'Address: ' . $store->address : null,
            'Website: ' . route('storefront.home'),
        ]);
        if ($contact !== []) {
            $lines[] = '';
            $lines[] = '## Contact';
            $lines[] = '';
            array_push($lines, ...$contact);
        }

        $body = implode("\n", array_map(fn ($line) => $line ?? '', $lines));
        $body = preg_replace("/\n{3,}/", "\n\n", trim($body)) . "\n";

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
