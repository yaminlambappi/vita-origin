<?php

use App\Models\PortfolioProfile;
use App\Models\ProjectLead;
use App\Models\Service;
use App\Models\StudioOffer;
use App\Models\StudioSetting;
use App\Models\StudioStudy;
use App\Models\User;
use App\Services\Content\StorefrontContent;
use App\Settings\GeneralSettings;
use App\Support\OfferCatalog;
use Illuminate\Support\Facades\File;

function contentSeeder(): StorefrontContent
{
    return app(StorefrontContent::class);
}

it('does not write on a dry run and is idempotent after a real run', function () {
    $before = StudioSetting::query()->value('hero_title');
    $user = User::factory()->create(['email' => 'keep-lead@example.com']);
    $lead = ProjectLead::query()->create([
        'name' => 'Keep Me',
        'email' => 'keep-lead@example.com',
        'description' => 'This operational lead must survive content seeding unchanged.',
    ]);

    $dry = contentSeeder()->run(['dry_run' => true]);
    expect($dry->changes())->toBeGreaterThan(0)
        ->and(StudioSetting::query()->value('hero_title'))->toBe($before)
        ->and(Service::query()->where('slug', 'ai-chat-agent')->exists())->toBeFalse();

    $first = contentSeeder()->run();
    expect($first->changes())->toBeGreaterThan(0)
        ->and(StudioSetting::query()->value('hero_title'))->toBe('Customers get an answer, even when you are closed.')
        ->and((int) Service::query()->where('slug', 'ai-chat-agent')->value('starting_price'))->toBe(299)
        ->and(StudioSetting::contentRedirect('services', 'full-stack-web-development'))->toBe('/services/web-applications')
        ->and(StudioSetting::contentRedirect('offers', 'landing-pages'))->toBe('/services/web-applications')
        ->and(OfferCatalog::price(OfferCatalog::packages()['starter-stack']))->toBe('$549')
        ->and(OfferCatalog::price(OfferCatalog::packages()['discovery-call']))->toBe('Free');

    $second = contentSeeder()->run();
    expect($second->changes())->toBe(0);

    expect(User::query()->whereKey($user->id)->value('email'))->toBe('keep-lead@example.com')
        ->and(ProjectLead::query()->count())->toBe(1)
        ->and($lead->fresh()->description)->toBe('This operational lead must survive content seeding unchanged.');
});

it('fails strict mode when a public field still has an owner placeholder', function () {
    $before = StudioSetting::query()->value('hero_title');
    $path = storage_path('framework/testing/vita-placeholder.json');
    File::ensureDirectoryExists(dirname($path));
    $raw = str_replace(
        'AI Chat Agent for your Website',
        'AI Chat Agent [[OWNER: confirm the name]]',
        File::get(database_path('content/vita-origin.content.json')),
    );
    File::put($path, $raw);

    expect(fn () => contentSeeder()->run(['path' => $path, 'strict' => true]))
        ->toThrow(RuntimeException::class);

    expect(StudioSetting::query()->value('hero_title'))->toBe($before)
        ->and(Service::query()->where('slug', 'ai-chat-agent')->exists())->toBeFalse();
});

it('rolls a snapshot back and deactivates a seeder row removed from the file', function () {
    $before = StudioSetting::query()->value('hero_title');
    $directory = storage_path('framework/testing/seed-backups');
    File::deleteDirectory($directory);

    $seeded = contentSeeder()->run(['snapshot' => true, 'backup_dir' => $directory]);
    expect($seeded->snapshotPath)->not->toBeNull()
        ->and(Service::query()->where('slug', 'ai-promo-video')->exists())->toBeTrue();

    contentSeeder()->rollback($seeded->snapshotPath);
    expect(StudioSetting::query()->value('hero_title'))->toBe($before)
        ->and(Service::query()->where('slug', 'ai-promo-video')->exists())->toBeFalse();

    contentSeeder()->run();
    $document = StorefrontContent::launchDefaults();
    $document['services'] = array_values(array_filter(
        $document['services'],
        fn (array $service) => $service['slug'] !== 'ai-promo-video',
    ));
    $path = storage_path('framework/testing/vita-without-video.json');
    File::put($path, json_encode($document));

    $trimmed = contentSeeder()->run(['path' => $path]);
    expect($trimmed->changes())->toBeGreaterThan(0)
        ->and(Service::query()->where('slug', 'ai-promo-video')->value('is_published'))->toBeFalse()
        ->and(Service::query()->where('slug', 'ai-chat-agent')->value('is_published'))->toBeTrue();
});

it('upgrades the empty launch setup through the only database seeder', function () {
    seedEmptyStorefront();
    $studio = StudioSetting::current();
    expect($studio->content_version)->toBe('launch-empty-v1');

    $this->seed();

    expect($studio->refresh()->hero_title)->toBe('Customers get an answer, even when you are closed.')
        ->and((int) $studio->founding_spots_remaining)->toBe(5)
        ->and(StudioStudy::published()->count())->toBe(5)
        ->and(app(GeneralSettings::class)->tagline)->toBe('Intelligence, Engineered.')
        ->and(Service::published()->count())->toBe(9)
        ->and(StudioOffer::query()->where('is_published', true)->count())->toBe(5)
        ->and(PortfolioProfile::current()->is_published)->toBeTrue();
});

it('installs missing launch records without overwriting existing site settings or content', function () {
    seedEmptyStorefront();
    $studio = StudioSetting::current();
    $studio->update(['hero_title' => 'Our independent studio']);
    $settings = app(GeneralSettings::class);
    $settings->tagline = 'An updated tagline';
    $settings->save();

    $this->seed();

    expect($studio->refresh()->hero_title)->toBe('Our independent studio')
        ->and(app(GeneralSettings::class)->tagline)->toBe('An updated tagline')
        ->and(Service::published()->count())->toBe(9)
        ->and(StudioOffer::query()->where('is_published', true)->count())->toBe(5);
});
