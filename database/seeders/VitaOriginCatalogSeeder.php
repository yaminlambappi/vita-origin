<?php

namespace Database\Seeders;

use App\Models\OfferTier;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\StudioOffer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Idempotent catalog seeder for Vita-Origin beverage products.
 *
 * Upserts the approved product set, then removes non-catalog services/offers.
 * Administrator-managed rows are not overwritten.
 */
class VitaOriginCatalogSeeder extends Seeder
{
    public const MANAGED = 'catalog-seeder';

    /** @var list<string|null> */
    private const MUTABLE_MANAGERS = [null, 'seeder', self::MANAGED];

    /** @var array<string, int> */
    private array $categoryIds = [];

    /** @var array<string, int> */
    private array $serviceIds = [];

    /** @var array<string, int> */
    private array $prices = [];

    private int $updated = 0;

    private int $created = 0;

    private int $skipped = 0;

    private int $removed = 0;

    public function run(): void
    {
        $catalog = require database_path('content/vita-origin-catalog.php');
        if (! is_array($catalog)) {
            throw new RuntimeException('vita-origin-catalog.php must return an array.');
        }

        $this->prices = $catalog['prices'] ?? [];
        $serviceSlugs = collect($catalog['services'] ?? [])->pluck('slug')->filter()->values()->all();
        $offerSlugs = collect($catalog['offers'] ?? [])->pluck('slug')->filter()->values()->all();
        $categorySlugs = collect($catalog['categories'] ?? [])->pluck('slug')->filter()->values()->all();
        $tierKeys = collect($catalog['offers'] ?? [])
            ->flatMap(fn (array $offer) => collect($offer['tiers'] ?? [])->pluck('booking_key'))
            ->filter()
            ->values()
            ->all();

        if ($serviceSlugs === []) {
            throw new RuntimeException('Catalog must define at least one product/service.');
        }

        DB::transaction(function () use ($catalog, $serviceSlugs, $offerSlugs, $categorySlugs, $tierKeys): void {
            foreach ($catalog['categories'] ?? [] as $category) {
                $this->upsertCategory($category);
            }
            foreach ($catalog['services'] ?? [] as $service) {
                $this->upsertService($service);
            }
            foreach ($catalog['offers'] ?? [] as $offer) {
                $this->upsertOffer($offer);
            }

            $this->pruneStaleCatalog($serviceSlugs, $offerSlugs, $categorySlugs, $tierKeys);
        });

        $this->command?->info(sprintf(
            'Vita-Origin catalog seed complete: %d created, %d updated, %d skipped, %d removed.',
            $this->created,
            $this->updated,
            $this->skipped,
            $this->removed
        ));
    }

    /**
     * @param  list<string>  $serviceSlugs
     * @param  list<string>  $offerSlugs
     * @param  list<string>  $categorySlugs
     * @param  list<string>  $tierKeys
     */
    private function pruneStaleCatalog(array $serviceSlugs, array $offerSlugs, array $categorySlugs, array $tierKeys): void
    {
        $staleOffers = StudioOffer::query()->whereNotIn('slug', $offerSlugs)->get();
        foreach ($staleOffers as $offer) {
            $offer->tiers()->delete();
            $offer->delete();
            $this->removed++;
            $this->command?->warn("Removed previous offer {$offer->slug}.");
        }

        // Keep only the package keys defined in the catalog (booking_key is globally unique).
        $removedTier = OfferTier::query()->whereNotIn('booking_key', $tierKeys)->delete();
        $this->removed += $removedTier;

        $staleServices = Service::query()->whereNotIn('slug', $serviceSlugs)->get();
        foreach ($staleServices as $service) {
            StudioOffer::query()->where('service_id', $service->id)->update(['service_id' => null]);
            $service->delete();
            $this->removed++;
            $this->command?->warn("Removed previous service {$service->slug}.");
        }

        if ($categorySlugs !== []) {
            $staleCategories = ServiceCategory::query()->whereNotIn('slug', $categorySlugs)->get();
            foreach ($staleCategories as $category) {
                if ($category->services()->exists()) {
                    continue;
                }
                $category->delete();
                $this->removed++;
                $this->command?->warn("Removed unused category {$category->slug}.");
            }
        }
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function upsertCategory(array $record): void
    {
        $existing = ServiceCategory::query()->where('slug', $record['slug'])->first();
        if ($existing && ! $this->mayMutate($existing->managed_by ?? null)) {
            $this->skipped++;
            $this->categoryIds[$record['slug']] = $existing->id;
            $this->command?->warn("Skipped category {$record['slug']} (managed by {$existing->managed_by}).");

            return;
        }

        $payload = [
            'name' => $record['name'],
            'slug' => $record['slug'],
            'summary' => $record['summary'] ?? null,
            'sort_order' => (int) ($record['sort_order'] ?? 0),
            'is_published' => true,
            'managed_by' => self::MANAGED,
        ];
        $payload['content_hash'] = $this->hash($payload);

        if ($existing) {
            $existing->fill($payload)->save();
            $this->updated++;
            $this->categoryIds[$record['slug']] = $existing->id;

            return;
        }

        $created = ServiceCategory::query()->create($payload);
        $this->created++;
        $this->categoryIds[$record['slug']] = $created->id;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function upsertService(array $record): void
    {
        $categoryId = $this->categoryIds[$record['category']]
            ?? (int) ServiceCategory::query()->where('slug', $record['category'])->value('id');
        if ($categoryId === 0) {
            throw new RuntimeException('Unknown service category: ' . $record['category']);
        }

        $existing = Service::query()->where('slug', $record['slug'])->first();
        if ($existing && ! $this->mayMutate($existing->managed_by ?? null)) {
            $this->skipped++;
            $this->serviceIds[$record['slug']] = $existing->id;
            $this->command?->warn("Skipped service {$record['slug']} (managed by {$existing->managed_by}).");

            return;
        }

        $deliverables = array_values($record['deliverables'] ?? []);
        $features = array_values($record['features'] ?? $deliverables);
        $technologies = array_values($record['technologies'] ?? []);
        $body = trim(implode("\n\n", array_filter([
            $record['problem'] ?? null,
            $record['stakes'] ?? null,
            $record['outcome'] ?? null,
            $technologies !== [] ? 'Technologies: ' . implode(', ', $technologies) . '.' : null,
        ])));

        $note = (string) ($record['price_note'] ?? 'Custom quotation after discovery.');
        $starting = $this->money($record['price_key'] ?? null);

        $payload = [
            'service_category_id' => $categoryId,
            'name' => $record['title'],
            'slug' => $record['slug'],
            'tagline' => $record['tagline'] ?? null,
            'summary' => $record['summary'],
            'body' => $body !== '' ? $body : $record['summary'],
            'problem' => $record['problem'] ?? null,
            'stakes' => $record['stakes'] ?? null,
            'outcome' => $record['outcome'] ?? null,
            'features' => $features,
            'deliverables' => $deliverables,
            'process_steps' => array_values($record['process_steps'] ?? []),
            'faqs' => array_values($record['faqs'] ?? []),
            'timeline' => $record['timeline'] ?? null,
            'who_its_for' => $record['who_its_for'] ?? null,
            'pricing_note' => $note,
            'price_note' => $note,
            'starting_price' => $starting,
            'currency' => 'USD',
            'billing_type' => $record['billing_type'] ?? 'quote',
            'monthly_price' => $this->money($record['monthly_key'] ?? null),
            'is_price_public' => (bool) ($record['is_price_public'] ?? false),
            'cta_label' => $record['cta_label'] ?? 'Book a free 20-minute call',
            'cta_url' => $record['cta_url'] ?? '/start?service=' . $record['slug'],
            'icon' => $record['icon'] ?? $record['category'],
            'image_path' => ($existing && $existing->image_path && ! str_starts_with($existing->image_path, 'liquid/'))
                ? $existing->image_path
                : ($record['image_path'] ?? null),
            'is_featured' => (bool) ($record['is_featured'] ?? false),
            'is_published' => true,
            'sort_order' => (int) ($record['sort_order'] ?? 0),
            'seo_title' => $record['seo_title'] ?? $record['title'],
            'seo_description' => $record['seo_description'] ?? $record['summary'],
            'redirect_to' => null,
            'managed_by' => self::MANAGED,
        ];
        $payload['content_hash'] = $this->hash($payload);

        if ($existing) {
            $existing->fill($payload)->save();
            $this->updated++;
            $this->serviceIds[$record['slug']] = $existing->id;

            return;
        }

        $created = Service::query()->create($payload);
        $this->created++;
        $this->serviceIds[$record['slug']] = $created->id;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function upsertOffer(array $record): void
    {
        $serviceId = $this->serviceIds[$record['service_slug']]
            ?? (int) Service::query()->where('slug', $record['service_slug'])->value('id');
        if ($serviceId === 0) {
            throw new RuntimeException('Offer ' . $record['slug'] . ' references unknown service ' . $record['service_slug']);
        }

        $existing = StudioOffer::query()->where('slug', $record['slug'])->first();
        if ($existing && ! $this->mayMutate($existing->managed_by ?? null)) {
            $this->skipped++;
            $this->command?->warn("Skipped offer {$record['slug']} (managed by {$existing->managed_by}).");

            return;
        }

        $payload = [
            'service_id' => $serviceId,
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
            'chat_examples' => $record['chat_examples'] ?? null,
            'demo_category' => $record['demo_category'],
            'artwork' => $record['artwork'] ?? 'harmonic-knot.webp',
            'is_published' => true,
            'sort_order' => (int) ($record['sort_order'] ?? 0),
            'redirect_to' => null,
            'managed_by' => self::MANAGED,
        ];

        if (Schema::hasColumn('studio_offers', 'email_subject')) {
            $payload['email_subject'] = $record['email_subject'] ?? null;
            $payload['email_preview'] = $record['email_preview'] ?? null;
            $payload['email_body'] = $record['email_body'] ?? null;
            $payload['campaign_cta_label'] = $record['campaign_cta_label'] ?? null;
            $payload['campaign_utm'] = $record['campaign_utm'] ?? null;
        }

        $payload['content_hash'] = $this->hash($payload);

        if ($existing) {
            $existing->fill($payload)->save();
            $offer = $existing;
            $this->updated++;
        } else {
            $offer = StudioOffer::query()->create($payload);
            $this->created++;
        }

        foreach (array_values($record['tiers'] ?? []) as $index => $tier) {
            $this->upsertTier($offer, $tier, $index);
        }
    }

    /**
     * @param  array<string, mixed>  $tier
     */
    private function upsertTier(StudioOffer $offer, array $tier, int $index): void
    {
        $existing = OfferTier::query()->where('booking_key', $tier['booking_key'])->first();
        if ($existing && (int) $existing->studio_offer_id !== (int) $offer->id && ! $this->mayMutate($existing->managed_by ?? null)) {
            throw new RuntimeException("Tier booking_key {$tier['booking_key']} belongs to another offer and is admin-managed.");
        }
        if ($existing && (int) $existing->studio_offer_id !== (int) $offer->id && $this->mayMutate($existing->managed_by ?? null)) {
            // Allow reclaiming seeder-managed keys only when they still point at a catalog offer we own.
            if (($existing->managed_by ?? null) !== self::MANAGED && ($existing->managed_by ?? null) !== 'seeder' && $existing->managed_by !== null) {
                throw new RuntimeException("Tier booking_key {$tier['booking_key']} is already in use.");
            }
        }

        $price = $this->money($tier['price_key'] ?? null);
        if ($price === null && array_key_exists('price', $tier)) {
            $price = (int) $tier['price'];
        }
        if ($price === null) {
            throw new RuntimeException("Tier {$tier['booking_key']} is missing a known price_key.");
        }

        $payload = [
            'studio_offer_id' => $offer->id,
            'booking_key' => $tier['booking_key'],
            'name' => $tier['name'],
            'format' => $tier['format'] ?? null,
            'summary' => $tier['summary'],
            'price' => $price,
            'monthly' => $this->money($tier['monthly_key'] ?? null),
            'monthly_details' => $tier['monthly_details'] ?? null,
            'from' => (bool) ($tier['from'] ?? false),
            'price_label' => $tier['price_label'] ?? null,
            'delivery' => $tier['delivery'],
            'sort_order' => (int) ($tier['sort_order'] ?? $index),
            'managed_by' => self::MANAGED,
        ];
        $payload['content_hash'] = $this->hash($payload);

        if ($existing) {
            if (! $this->mayMutate($existing->managed_by ?? null)) {
                $this->skipped++;

                return;
            }
            $existing->fill($payload)->save();
            $this->updated++;

            return;
        }

        OfferTier::query()->create($payload);
        $this->created++;
    }

    private function mayMutate(?string $managedBy): bool
    {
        return in_array($managedBy, self::MUTABLE_MANAGERS, true);
    }

    private function money(?string $key): ?int
    {
        if ($key === null || $key === '') {
            return null;
        }
        if (! array_key_exists($key, $this->prices)) {
            throw new RuntimeException("Unknown catalog price key: {$key}");
        }

        return (int) $this->prices[$key];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hash(array $payload): string
    {
        unset($payload['content_hash']);
        ksort($payload);

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
