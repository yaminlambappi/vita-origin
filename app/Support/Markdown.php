<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;

class Markdown
{
    /**
     * Render admin-authored Markdown. Raw HTML is stripped and unsafe link
     * protocols (javascript:, data:) are removed, so the output is XSS-safe.
     */
    public static function render(?string $markdown): HtmlString
    {
        if (blank($markdown)) {
            return new HtmlString('');
        }

        $html = Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
            'external_link' => [
                'internal_hosts' => [parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost'],
                'open_in_new_window' => true,
                'nofollow' => '',
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ], [new ExternalLinkExtension]);

        return new HtmlString($html);
    }

    /** Add stable targets to the h2 elements emitted by the Markdown renderer. */
    public static function indexed(?string $markdown): array
    {
        $headings = [];
        $html = preg_replace_callback('~<h2>(.*?)</h2>~s', function ($match) use (&$headings) {
            $label = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($label === '') {
                return $match[0];
            }
            $id = 'reading-section-' . (count($headings) + 1);
            $headings[$id] = $label;

            return '<h2 id="' . $id . '">' . $match[1] . '</h2>';
        }, static::render($markdown)->toHtml());

        return ['html' => new HtmlString($html), 'headings' => $headings];
    }

    public static function plain(?string $markdown, int $limit = 160): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) static::render($markdown))));

        return Str::limit($text, $limit);
    }
}
