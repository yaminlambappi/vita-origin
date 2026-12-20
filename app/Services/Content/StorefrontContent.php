<?php

namespace App\Services\Content;

use App\Models\ContentVersion;
use App\Models\Faq;
use App\Models\OfferTier;
use App\Models\Page;
use App\Models\PortfolioProfile;
use App\Models\PortfolioSkill;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StudioOffer;
use App\Models\StudioSetting;
use App\Models\StudioStudy;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\IntegrationSettings;
use App\Settings\SeoSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Spatie\LaravelSettings\Settings;

class StorefrontContent
{
    public const MANAGED = 'seeder';

    /** @var array<string, int> */
    private array $categoryIds = [];

    private bool $dry = false;

    private bool $force = false;

    private bool $installing = false;

    private SeedReport $report;

    /** @var array{created: list<array{table: string, column: string, value: string}>, rows: list<array{table: string, row: array<string, mixed>}>} */
    private array $snapshot = ['created' => [], 'rows' => []];

    public static function launchDefaults(): array
    {
        $path = database_path('content/vita-origin.content.json');

        return json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array{dry_run?: bool, force?: bool, install?: bool, strict?: bool, snapshot?: bool, rollback?: ?string, path?: ?string, write_report?: bool, backup_dir?: string}  $options
     */
    public function run(array $options = []): SeedReport
    {
        if (! empty($options['rollback'])) {
            return $this->rollback((string) $options['rollback']);
        }

        $this->dry = (bool) ($options['dry_run'] ?? false);
        $this->force = (bool) ($options['force'] ?? false);
        $this->installing = (bool) ($options['install'] ?? false);
        $this->report = new SeedReport($this->dry ? 'dry-run' : 'apply');
        $this->snapshot = ['created' => [], 'rows' => []];
        $this->categoryIds = [];

        $path = $options['path'] ?? database_path('content/vita-origin.content.json');
        if (! is_file($path)) {
            throw new RuntimeException('Content file not found: ' . $path);
        }

        $raw = File::get($path);
        $document = json_decode($raw, true);
        if (! is_array($document)) {
            throw new RuntimeException('Content file must be a JSON object.');
        }

        $version = (string) ($document['version'] ?? 'unversioned');
        if ($this->installing && ContentVersion::query()->where('key', 'vita-origin')->where('version', $version)->exists()) {
            return $this->report;
        }

        $document = $this->interpolate($document);
        if ($options['strict'] ?? false) {
            $this->assertNoPlaceholders($document);
        }

        $apply = function () use ($document, $raw, $version): void {
            $studio = StudioSetting::query()->first();
            $priorSettings = null;
            if ($this->installing && $studio) {
                $priorSettings = $studio->content_version === ($document['upgrade_from_empty']['version'] ?? null)
                    ? ($document['upgrade_from_empty']['settings'] ?? [])
                    : [];
            }

            $this->syncCategories($document['categories'] ?? []);
            $this->syncServices($document['services'] ?? [], $document['prices'] ?? []);
            $this->syncOffers($document['offers'] ?? [], $document['prices'] ?? []);
            $this->syncFaqs($document['faqs'] ?? []);
            $this->syncPages($document['pages'] ?? []);
            $this->installPortfolio($document['portfolio'] ?? []);
            $this->installStudies($document['studio_studies'] ?? []);

            if (isset($document['studio']) && is_array($document['studio'])) {
                $this->syncStudio($document, $studio);
            }
            $this->syncMarketingSettings($document['settings'] ?? [], $document['inbox'] ?? null, $priorSettings);
            $this->syncVersion($version, hash('sha256', $raw));

            if (! $this->installing) {
                $this->syncLegacyCategories($document['legacy']['categories'] ?? []);
                $this->syncLegacySlugs(Service::class, 'services', $document['legacy']['services'] ?? []);
                $this->syncLegacySlugs(StudioOffer::class, 'studio_offers', $document['legacy']['offers'] ?? []);
                $this->syncLegacyFaqs($document['legacy']['faqs'] ?? []);
                $this->deactivateMissing(ServiceCategory::class, 'service_categories', $this->slugs($document, 'categories', 'categories'));
                $this->deactivateMissing(Service::class, 'services', $this->slugs($document, 'services', 'services'));
                $this->deactivateMissing(StudioOffer::class, 'studio_offers', $this->slugs($document, 'offers', 'offers'));
                $this->deactivateMissing(Faq::class, 'faqs', $this->slugs($document, 'faqs', 'faqs'));
                $this->deactivateMissing(Page::class, 'pages', $this->slugs($document, 'pages', null));
            }
        };

        if ($this->dry) {
            $apply();
        } else {
            DB::transaction(function () use ($apply, $options): void {
                $apply();
                if (($options['snapshot'] ?? ! app()->runningUnitTests()) && $this->report->changes() > 0) {
                    $this->report->snapshotPath = $this->writeSnapshot($options['backup_dir'] ?? storage_path('seed-backups'));
                }
            });
            $this->forgetCaches();
        }

        if ($options['write_report'] ?? ! app()->runningUnitTests()) {
            File::put(base_path('SEED_REPORT.md'), $this->report->markdown());
        }

        return $this->report;
    }

    public function rollback(string $file): SeedReport
    {
        $path = $this->resolveSnapshotPath($file);
        $data = json_decode(File::get($path), true);
        if (! is_array($data) || ! isset($data['rows'], $data['created'])) {
            throw new RuntimeException('Snapshot file is not a Vita-Origin content backup.');
        }

        $report = new SeedReport('rollback');
        DB::transaction(function () use ($data, $report): void {
            foreach (array_reverse($data['created']) as $created) {
                $query = DB::table($created['table'])->where($created['column'], $created['value']);
                if (Schema::hasColumn($created['table'], 'managed_by')) {
                    $query->where('managed_by', self::MANAGED);
                }
                $report->bump($created['table'], 'updated');
                $query->delete();
            }

            foreach ($data['rows'] as $item) {
                $row = $item['row'];
                $id = $row['id'] ?? null;
                unset($row['id']);
                if ($id === null) {
                    continue;
                }
                foreach ($row as $key => $value) {
                    if (is_array($value)) {
                        $row[$key] = json_encode($value);
                    }
                }
                if ($item['table'] === 'studio_settings' && array_key_exists('page_copy', $row)) {
                    $current = StudioSetting::query()->lockForUpdate()->find($id);
                    $savedCopy = json_decode($row['page_copy'] ?? 'null', true) ?? [];
                    $row['page_copy'] = json_encode(array_replace($current?->page_copy ?? [], $savedCopy), JSON_THROW_ON_ERROR);
                }
                DB::table($item['table'])->where('id', $id)->update($row);
                $report->bump($item['table'], 'updated');
            }
        });
        $this->forgetCaches();

        return $report;
    }

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    private function interpolate(array $document): array
    {
        $prices = $document['prices'] ?? [];
        $walk = function (mixed $value) use (&$walk, $prices): mixed {
            if (is_array($value)) {
                foreach ($value as $key => $item) {
                    $value[$key] = $walk($item);
                }

                return $value;
            }
            if (! is_string($value)) {
                return $value;
            }

            return preg_replace_callback('/\{price:([a-z0-9_]+)\}/', function (array $match) use ($prices): string {
                if (! array_key_exists($match[1], $prices)) {
                    throw new RuntimeException('Unknown price key: ' . $match[1]);
                }

                return number_format((int) $prices[$match[1]]);
            }, $value);
        };

        return $walk($document);
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function assertNoPlaceholders(array $document): void
    {
        $found = [];
        $walk = function (mixed $value, string $path) use (&$walk, &$found): void {
            if (is_array($value)) {
                foreach ($value as $key => $item) {
                    $walk($item, $path . '.' . $key);
                }

                return;
            }
            if (is_string($value) && str_contains($value, '[[OWNER:')) {
                $found[] = $path;
            }
        };
        $walk($document, 'content');
        if ($found !== []) {
            throw new RuntimeException('Owner placeholders are still in public content: ' . implode(', ', $found));
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     */
    private function syncCategories(array $records): void
    {
        foreach ($records as $record) {
            $saved = $this->upsert(ServiceCategory::class, 'service_categories', 'slug', $record['slug'], [
                'name' => $record['name'],
                'slug' => $record['slug'],
                'summary' => $record['summary'] ?? null,
                'sort_order' => (int) ($record['sort_order'] ?? 0),
                'is_published' => (bool) ($record['is_active'] ?? true),
            ]);
            $this->categoryIds[$record['slug']] = (int) ($saved->id ?? 0);
        }
    }

    /**
     * @param  list<string>  $slugs
     */
    private function syncLegacyCategories(array $slugs): void
    {
        foreach ($slugs as $slug) {
            $existing = ServiceCategory::query()->where('slug', $slug)->first();
            if (! $existing) {
                $this->report->warn("Legacy category not found: {$slug}");

                continue;
            }
            $this->upsert(ServiceCategory::class, 'service_categories', 'slug', $slug, [
                'is_published' => false,
            ], $existing);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @param  array<string, int|string>  $prices
     */
    private function syncServices(array $records, array $prices): void
    {
        foreach ($records as $record) {
            $categoryId = $this->categoryIds[$record['category']] ?? (int) ServiceCategory::query()->where('slug', $record['category'])->value('id');
            if ($categoryId === 0 && ! $this->dry) {
                throw new RuntimeException('Unknown service category: ' . $record['category']);
            }
            $deliverables = array_values($record['deliverables'] ?? []);
            $note = (string) ($record['price_note'] ?? '');
            $this->upsert(Service::class, 'services', 'slug', $record['slug'], [
                'service_category_id' => $categoryId,
                'name' => $record['title'],
                'slug' => $record['slug'],
                'tagline' => $record['tagline'] ?? null,
                'summary' => $record['summary'],
                'body' => $record['body'] ?? trim(($record['problem'] ?? '') . "\n\n" . ($record['stakes'] ?? '') . "\n\n" . ($record['outcome'] ?? '')),
                'problem' => $record['problem'] ?? null,
                'stakes' => $record['stakes'] ?? null,
                'outcome' => $record['outcome'] ?? null,
                'features' => $deliverables,
                'deliverables' => $deliverables,
                'process_steps' => array_values($record['process_steps'] ?? []),
                'faqs' => array_values($record['faqs'] ?? []),
                'timeline' => $record['timeline'] ?? null,
                'who_its_for' => $record['who_its_for'] ?? null,
                'pricing_note' => $note,
                'price_note' => $note,
                'starting_price' => $this->money($prices, $record['price_key'] ?? null),
                'currency' => $record['currency'] ?? 'USD',
                'price_bdt' => $record['price_bdt'] ?? null,
                'billing_type' => $record['billing_type'] ?? 'quote',
                'monthly_price' => $this->money($prices, $record['monthly_key'] ?? null),
                'is_price_public' => (bool) ($record['is_price_public'] ?? true),
                'cta_label' => $record['cta_label'] ?? 'Book a free 20-minute call',
                'cta_url' => $record['cta_url'] ?? '/start?service=' . $record['slug'],
                'icon' => $record['icon'] ?? $record['category'],
                'is_featured' => (bool) ($record['is_featured'] ?? false),
                'is_published' => (bool) ($record['is_active'] ?? true),
                'sort_order' => (int) ($record['sort_order'] ?? 0),
                'seo_title' => $record['seo_title'] ?? null,
                'seo_description' => $record['seo_description'] ?? null,
                'demo_url' => filled($record['demo_url'] ?? null) ? $record['demo_url'] : null,
                'redirect_to' => null,
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     * @param  array<string, int|string>  $prices
     */
    private function syncOffers(array $records, array $prices): void
    {
        foreach ($records as $record) {
            $existing = StudioOffer::query()->where('slug', $record['slug'])->first();
            $offer = $this->upsert(StudioOffer::class, 'studio_offers', 'slug', $record['slug'], [
                'slug' => $record['slug'],
                'title' => $record['title'],
                'summary' => $record['summary'],
                'audience' => $record['audience'],
                'exclusions' => $record['exclusions'],
                'features' => array_values($record['features'] ?? []),
                'steps' => array_values($record['steps'] ?? []),
                'faqs' => array_values($record['faqs'] ?? []),
                'problem' => $record['problem'] ?? null,
                'stakes' => $record['stakes'] ?? null,
                'outcome' => $record['outcome'] ?? null,
                'demo_category' => $record['demo_category'],
                'artwork' => $record['artwork'] ?? 'harmonic-knot.webp',
                'is_published' => (bool) ($record['is_active'] ?? true),
                'sort_order' => (int) ($record['sort_order'] ?? 0),
                'redirect_to' => null,
            ], $existing);

            foreach ($record['tiers'] ?? [] as $index => $tier) {
                $this->upsert(OfferTier::class, 'offer_tiers', 'booking_key', $tier['booking_key'], [
                    'studio_offer_id' => $offer?->id ?? 0,
                    'booking_key' => $tier['booking_key'],
                    'name' => $tier['name'],
                    'format' => $tier['format'] ?? null,
                    'summary' => $tier['summary'],
                    'price' => $this->money($prices, $tier['price_key'] ?? null) ?? (int) ($tier['price'] ?? 0),
                    'monthly' => $this->money($prices, $tier['monthly_key'] ?? null),
                    'from' => (bool) ($tier['from'] ?? false),
                    'price_label' => $tier['price_label'] ?? null,
                    'delivery' => $tier['delivery'],
                    'sort_order' => (int) ($tier['sort_order'] ?? $index),
                ]);
            }
        }
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  list<array{slug: string, redirect_to: string}>  $records
     */
    private function syncLegacySlugs(string $modelClass, string $table, array $records): void
    {
        foreach ($records as $record) {
            /** @var Model|null $existing */
            $existing = $modelClass::query()->where('slug', $record['slug'])->first();
            if (! $existing) {
                $this->report->warn("Legacy {$table} row not found: {$record['slug']}");

                continue;
            }
            $this->upsert($modelClass, $table, 'slug', $record['slug'], [
                'is_published' => false,
                'redirect_to' => $record['redirect_to'],
            ], $existing);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     */
    private function syncFaqs(array $records): void
    {
        foreach ($records as $record) {
            $this->upsert(Faq::class, 'faqs', 'slug', $record['slug'], [
                'slug' => $record['slug'],
                'question' => $record['question'],
                'answer' => $record['answer'],
                'group' => $record['group'] ?? 'general',
                'sort_order' => (int) ($record['sort_order'] ?? 0),
                'is_published' => (bool) ($record['is_active'] ?? true),
            ]);
        }
    }

    /**
     * @param  list<array{question: string, slug: string}>  $records
     */
    private function syncLegacyFaqs(array $records): void
    {
        foreach ($records as $record) {
            $existing = Faq::query()->where('slug', $record['slug'])->orWhere('question', $record['question'])->first();
            if (! $existing) {
                $this->report->warn('Legacy FAQ not found: ' . $record['question']);

                continue;
            }
            $this->upsert(Faq::class, 'faqs', 'slug', $record['slug'], [
                'slug' => $record['slug'],
                'question' => $existing->question,
                'answer' => $existing->answer,
                'group' => $existing->group,
                'sort_order' => $existing->sort_order,
                'is_published' => false,
            ], $existing);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $records
     */
    private function syncPages(array $records): void
    {
        foreach ($records as $record) {
            $this->upsert(Page::class, 'pages', 'slug', $record['slug'], [
                'title' => $record['title'],
                'slug' => $record['slug'],
                'summary' => $record['summary'] ?? null,
                'body' => $record['body'],
                'meta_title' => $record['meta_title'] ?? $record['title'],
                'meta_description' => $record['meta_description'] ?? ($record['summary'] ?? null),
                'is_published' => (bool) ($record['is_active'] ?? true),
                'footer_group' => $record['footer_group'] ?? null,
                'sort_order' => (int) ($record['sort_order'] ?? 0),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function syncStudio(array $document, ?StudioSetting $studio): void
    {
        $source = $document['studio'];
        $isEmptyLaunch = $this->installing && $studio
            && $studio->content_version === ($document['upgrade_from_empty']['version'] ?? null)
            && $studio->content_hash === $this->hash($studio->only([
                ...array_keys($source), 'content_version', 'managed_by', 'founding_spots_remaining',
            ]));

        $replace = $this->force || $isEmptyLaunch;
        $pageCopy = $replace || (! $this->installing && ! $studio?->managed_by)
            ? array_replace($studio?->page_copy ?? [], $source['page_copy'] ?? [])
            : array_replace($source['page_copy'] ?? [], $studio?->page_copy ?? []);
        $sections = $replace
            ? array_replace($studio?->page_sections ?? [], $source['page_sections'] ?? [])
            : array_replace($source['page_sections'] ?? [], $studio?->page_sections ?? []);
        foreach (['offers', 'services'] as $type) {
            if (isset($document['legacy'][$type])) {
                $aliases = array_column($document['legacy'][$type], 'redirect_to', 'slug');
                $sections['redirects'][$type] = $this->installing
                    ? array_replace($aliases, $sections['redirects'][$type] ?? [])
                    : $aliases;
            }
        }

        $attributes = [
            'hero_eyebrow' => $source['hero_eyebrow'],
            'hero_title' => $source['hero_title'],
            'hero_body' => $source['hero_body'],
            'intro' => $source['intro'],
            'why_items' => $source['why_items'],
            'process_steps' => $source['process_steps'],
            'cta_title' => $source['cta_title'],
            'cta_body' => $source['cta_body'],
            'cta_label' => $source['cta_label'],
            'seo_title' => $source['seo_title'] ?? null,
            'seo_description' => $source['seo_description'] ?? null,
            'page_copy' => $pageCopy,
            'page_sections' => $sections,
            'founding_spots_remaining' => $studio?->managed_by && ! $replace && $studio->founding_spots_remaining !== null
                ? $studio->founding_spots_remaining
                : (int) ($document['prices']['founding_spots'] ?? 0),
            'content_version' => (string) ($document['version'] ?? 'unversioned'),
        ];

        if ($this->installing && $studio && ! $isEmptyLaunch) {
            $studio->fill(['page_copy' => $pageCopy, 'page_sections' => $sections]);
            if ($studio->isDirty(['page_copy', 'page_sections'])) {
                $this->report->bump('studio_settings', 'updated');
                if (! $this->dry) {
                    $this->snapshot['rows'][] = ['table' => 'studio_settings', 'row' => $studio->getRawOriginal()];
                    $studio->save();
                }
            }

            return;
        }

        $this->upsert(StudioSetting::class, 'studio_settings', 'id', (string) ($studio?->id ?? 0), $attributes, $studio);
    }

    private function installPortfolio(array $portfolio): void
    {
        if (empty($portfolio['profile']) || PortfolioProfile::query()->exists()) {
            return;
        }

        $this->createRecord(new PortfolioProfile($portfolio['profile']));
        foreach ($portfolio['skills'] ?? [] as $skill) {
            $existing = PortfolioSkill::query()->where('category', $skill['category'])->where('name', $skill['name'])->exists();
            if (! $existing) {
                $this->createRecord(new PortfolioSkill($skill));
            }
        }
    }

    private function installStudies(array $studies): void
    {
        if ($studies === [] || StudioStudy::query()->exists()) {
            return;
        }

        foreach (array_values($studies) as $position => $study) {
            $this->createRecord(new StudioStudy($study + ['sort_order' => $position, 'is_published' => true]));
        }
    }

    private function createRecord(Model $record): void
    {
        $this->report->bump($record->getTable(), 'created');
        if (! $this->dry) {
            $record->save();
            $this->snapshot['created'][] = ['table' => $record->getTable(), 'column' => 'id', 'value' => (string) $record->getKey()];
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $groups
     */
    private function syncMarketingSettings(array $groups, ?string $inbox, ?array $priorSettings = null): void
    {
        $map = [
            'general' => GeneralSettings::class,
            'homepage' => HomepageSettings::class,
            'seo' => SeoSettings::class,
            'integrations' => IntegrationSettings::class,
        ];

        foreach ($groups as $group => $values) {
            if (! isset($map[$group]) || ! is_array($values)) {
                continue;
            }
            app()->forgetInstance($map[$group]);
            /** @var Settings $settings */
            $settings = app($map[$group]);
            if ($priorSettings !== null) {
                $previous = $priorSettings[$group] ?? [];
                $values = array_filter($values, fn (string $key) => array_key_exists($key, $previous)
                    && $this->sameValue($settings->$key, $previous[$key]), ARRAY_FILTER_USE_KEY);
            }
            $this->syncSettingsObject($settings, $values);
        }

        if ($inbox === null) {
            return;
        }

        app()->forgetInstance(GeneralSettings::class);
        $general = app(GeneralSettings::class);
        $emails = [];
        foreach (['contact_email', 'notification_email', 'support_email'] as $field) {
            if ($this->shouldUseStudioInbox($general->{$field} ?? null)) {
                $emails[$field] = $inbox;
            }
        }
        if ($emails !== []) {
            $this->syncSettingsObject($general, $emails);
        }
    }

    private function shouldUseStudioInbox(mixed $current): bool
    {
        $current = strtolower(trim((string) $current));

        return $current === ''
            || str_ends_with($current, '@example.com')
            || $current === 'hello@vita-origin.local';
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function syncSettingsObject(Settings $settings, array $values): void
    {
        $dirty = [];
        foreach ($values as $property => $value) {
            if (! $this->sameValue($settings->{$property} ?? null, $value)) {
                $dirty[$property] = $value;
            } else {
                $this->report->bump('settings', 'unchanged');
            }
        }
        if ($dirty === []) {
            return;
        }

        foreach (array_keys($dirty) as $property) {
            $this->report->bump('settings', 'updated');
        }
        if ($this->dry) {
            return;
        }

        $group = $settings::group();
        $rows = DB::table('settings')->where('group', $group)->whereIn('name', array_keys($dirty))->get();
        foreach ($rows as $row) {
            $this->snapshot['rows'][] = ['table' => 'settings', 'row' => (array) $row];
        }
        foreach ($dirty as $property => $value) {
            $settings->{$property} = $value;
        }
        $settings->save();
    }

    private function syncVersion(string $version, string $hash): void
    {
        $key = str_starts_with($version, 'vita-') || str_contains($version, 'vita-origin') ? 'vita-origin' : 'vita-origin';
        $this->upsert(ContentVersion::class, 'content_versions', 'key', $key, [
            'key' => $key,
            'version' => $version,
            'content_hash' => $hash,
            'seeded_at' => now(),
        ]);
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $attributes
     */
    private function upsert(string $modelClass, string $table, string $key, string $value, array $attributes, ?Model $existing = null): ?Model
    {
        $existing ??= $modelClass::query()->where($key, $value)->first();
        if ($this->installing && $existing && ! in_array($table, ['studio_settings', 'content_versions'], true)) {
            $this->report->bump($table, 'unchanged');

            return $existing;
        }
        $managedBy = $existing ? ($existing->getAttributes()['managed_by'] ?? null) : null;
        if ($existing && filled($managedBy) && $managedBy !== self::MANAGED) {
            $this->report->bump($table, 'skipped');
            $this->report->warn("{$table} {$value} is managed by {$existing->getAttribute('managed_by')} and was left unchanged.");

            return $existing;
        }

        if ($table !== 'content_versions') {
            $attributes['managed_by'] = self::MANAGED;
        }
        if ($table !== 'content_versions') {
            $attributes['content_hash'] = $this->hash($attributes);
        }

        if ($existing && ! $this->force && $existing->getAttribute('content_hash') === ($attributes['content_hash'] ?? $existing->getAttribute('content_hash')) && $table !== 'content_versions') {
            $this->report->bump($table, 'unchanged');

            return $existing;
        }
        if ($table === 'content_versions' && $existing && ! $this->force && $existing->getAttribute('version') === $attributes['version'] && $existing->getAttribute('content_hash') === $attributes['content_hash']) {
            $this->report->bump($table, 'unchanged');

            return $existing;
        }

        $this->report->bump($table, $existing ? 'updated' : 'created');
        if ($this->dry) {
            return $existing;
        }

        if ($existing) {
            $this->snapshot['rows'][] = ['table' => $table, 'row' => $existing->getRawOriginal()];
            $existing->fill($attributes)->save();

            return $existing;
        }

        /** @var Model $created */
        $created = $modelClass::query()->create($attributes);
        $this->snapshot['created'][] = ['table' => $table, 'column' => $key, 'value' => (string) ($created->getAttribute($key) ?? $value)];

        return $created;
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  list<string>  $keep
     */
    private function deactivateMissing(string $modelClass, string $table, array $keep): void
    {
        $rows = $modelClass::query()
            ->where('managed_by', self::MANAGED)
            ->where('is_published', true)
            ->whereNotIn('slug', $keep)
            ->get();

        foreach ($rows as $row) {
            $this->report->bump($table, 'deactivated');
            $this->report->warn("Deactivated {$table} {$row->getAttribute('slug')} because it is no longer in the content file.");
            if ($this->dry) {
                continue;
            }
            $this->snapshot['rows'][] = ['table' => $table, 'row' => $row->getRawOriginal()];
            $row->forceFill(['is_published' => false])->save();
        }
    }

    /**
     * @param  array<string, mixed>  $document
     * @return list<string>
     */
    private function slugs(array $document, string $activeKey, ?string $legacyKey): array
    {
        $slugs = array_column($document[$activeKey] ?? [], 'slug');
        if ($legacyKey === null) {
            return $slugs;
        }
        $legacy = $document['legacy'][$legacyKey] ?? [];
        foreach ($legacy as $item) {
            $slugs[] = is_array($item) ? $item['slug'] : $item;
        }

        return $slugs;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hash(array $payload): string
    {
        unset($payload['content_hash']);
        $this->ksortRecursive($payload);

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function ksortRecursive(array &$value): void
    {
        foreach ($value as &$item) {
            if (is_array($item)) {
                $this->ksortRecursive($item);
            }
        }
        if (! array_is_list($value)) {
            ksort($value);
        }
    }

    /**
     * @param  array<string, int|string>  $prices
     */
    private function money(array $prices, ?string $key): ?int
    {
        if ($key === null || $key === '') {
            return null;
        }
        if (! array_key_exists($key, $prices)) {
            throw new RuntimeException('Unknown price key: ' . $key);
        }

        return (int) $prices[$key];
    }

    private function sameValue(mixed $current, mixed $value): bool
    {
        if (is_array($current) || is_array($value)) {
            $left = is_array($current) ? $current : [];
            $right = is_array($value) ? $value : [];
            $this->ksortRecursive($left);
            $this->ksortRecursive($right);

            return json_encode($left) === json_encode($right);
        }

        return $current == $value;
    }

    private function forgetCaches(): void
    {
        foreach (['storefront:nav', 'storefront:footer', 'storefront:sitemap-pages'] as $key) {
            Cache::forget($key);
        }
    }

    private function writeSnapshot(string $directory): string
    {
        File::ensureDirectoryExists($directory);
        $path = rtrim($directory, '/') . '/content-' . now()->format('Ymd-His') . '.json';
        $this->assertInsideStorage($directory);
        File::put($path, json_encode($this->snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $path;
    }

    private function resolveSnapshotPath(string $file): string
    {
        $path = is_file($file) ? $file : storage_path('seed-backups/' . basename($file));
        if (! is_file($path)) {
            throw new RuntimeException('Snapshot file not found: ' . $file);
        }

        return $this->assertInsideStorage($path);
    }

    private function assertInsideStorage(string $path): string
    {
        $real = realpath($path);
        $storage = realpath(storage_path());
        if ($real === false || $storage === false || ! str_starts_with($real, $storage)) {
            throw new RuntimeException('Content backups must stay inside storage.');
        }

        return $real;
    }
}
