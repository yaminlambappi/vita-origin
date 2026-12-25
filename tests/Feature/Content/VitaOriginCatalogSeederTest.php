<?php

use App\Models\Service;
use App\Models\StudioOffer;
use Database\Seeders\VitaOriginCatalogSeeder;
use Illuminate\Support\Facades\Artisan;

beforeEach(function () {
    seedEmptyStorefront();
});

it('seeds three published beverage products idempotently', function () {
    Artisan::call('db:seed', ['--class' => VitaOriginCatalogSeeder::class, '--no-interaction' => true]);

    $serviceSlugs = [
        'drinking-water',
        'electrolyte-drink',
        'fruit-juice',
    ];

    expect(Service::query()->count())->toBe(9)
        ->and(Service::query()->whereIn('slug', $serviceSlugs)->where('is_published', true)->count())->toBe(3)
        ->and(StudioOffer::query()->count())->toBe(0);

    foreach ($serviceSlugs as $slug) {
        $service = Service::query()->where('slug', $slug)->firstOrFail();
        expect($service->summary)->not->toBeEmpty()
            ->and($service->seo_title)->toContain('Vita-Origin')
            ->and($service->cta_url)->toContain($slug)
            ->and($service->managed_by)->toBe(VitaOriginCatalogSeeder::MANAGED)
            ->and($service->is_price_public)->toBeFalse();
    }

    $before = Service::query()->count();
    Artisan::call('db:seed', ['--class' => VitaOriginCatalogSeeder::class, '--no-interaction' => true]);
    expect(Service::query()->count())->toBe($before)
        ->and(Service::query()->whereIn('slug', $serviceSlugs)->pluck('slug')->unique()->count())->toBe(3);
});

it('preserves administrator-managed catalog rows', function () {
    Artisan::call('db:seed', ['--class' => VitaOriginCatalogSeeder::class, '--no-interaction' => true]);

    $service = Service::query()->where('slug', 'drinking-water')->firstOrFail();
    $service->update([
        'name' => 'Admin Locked Drinking Water',
        'managed_by' => 'admin',
        'content_hash' => 'admin-lock',
    ]);

    Artisan::call('db:seed', ['--class' => VitaOriginCatalogSeeder::class, '--no-interaction' => true]);

    expect($service->fresh()->name)->toBe('Admin Locked Drinking Water')
        ->and($service->fresh()->managed_by)->toBe('admin');
});

it('replaces previous catalog rows with Vita-Origin products only', function () {
    seedPublishedStorefront();
    expect(Service::query()->where('slug', 'drinking-water')->exists())->toBeTrue();

    Artisan::call('db:seed', ['--class' => VitaOriginCatalogSeeder::class, '--no-interaction' => true]);

    expect(Service::query()->count())->toBe(9)
        ->and(Service::query()->where('slug', 'ai-chat-agent')->exists())->toBeFalse()
        ->and(StudioOffer::query()->count())->toBe(0);
});
