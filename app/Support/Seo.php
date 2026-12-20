<?php

namespace App\Support;

/**
 * Per-page SEO metadata for storefront views.
 */
class Seo
{
    public ?string $title = null;

    public ?string $description = null;

    public ?string $canonical = null;

    public ?string $image = null;

    public string $type = 'website';

    public bool $noindex = false;

    /** @var array<int, array<string, mixed>> JSON-LD documents */
    public array $schema = [];

    /** @var array<int, array{name: string, url: ?string}> */
    public array $breadcrumbs = [];

    public static function make(?string $title = null, ?string $description = null): self
    {
        $seo = new self;
        $seo->title = $title;
        $seo->description = $description ? Markdown::plain($description, 300) : null;

        return $seo;
    }

    public function canonical(?string $url): self
    {
        $this->canonical = $url;

        return $this;
    }

    public function image(?string $url): self
    {
        $this->image = $url;

        return $this;
    }

    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function noindex(bool $noindex = true): self
    {
        $this->noindex = $noindex;

        return $this;
    }

    public function schema(array $document): self
    {
        $this->schema[] = ['@context' => 'https://schema.org'] + $document;

        return $this;
    }

    /**
     * WebPage entity derived from the current title, description and canonical URL.
     */
    public function webpage(?string $url = null): self
    {
        return $this->schema(array_filter([
            '@type' => 'WebPage',
            'name' => $this->title,
            'description' => $this->description,
            'url' => $url ?: $this->canonical,
            'isPartOf' => ['@type' => 'WebSite', 'url' => route('storefront.home')],
            'primaryImageOfPage' => $this->image ? ['@type' => 'ImageObject', 'url' => $this->image] : null,
        ], fn ($value) => $value !== null && $value !== ''));
    }

    /**
     * @param  array<int, array{0: string, 1: ?string}>  $items  [name, url] pairs, home first
     */
    public function breadcrumbs(array $items): self
    {
        $this->breadcrumbs = array_map(fn ($item) => ['name' => $item[0], 'url' => $item[1] ?? null], $items);

        return $this->schema([
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn ($item, $index) => array_filter([
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ]), $this->breadcrumbs, array_keys($this->breadcrumbs)),
        ]);
    }

    /**
     * Prefer a raster logo for Organization rich results; omit SVG defaults.
     */
    public static function organizationLogoUrl(?string $logoUrl): ?string
    {
        if (! $logoUrl) {
            return null;
        }

        $path = parse_url($logoUrl, PHP_URL_PATH) ?: $logoUrl;

        return str_ends_with(strtolower($path), '.svg') ? null : $logoUrl;
    }
}
