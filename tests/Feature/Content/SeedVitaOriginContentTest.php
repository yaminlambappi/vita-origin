<?php

use App\Models\ProjectLead;
use App\Models\StudioSetting;
use App\Models\User;
use App\Services\Content\StorefrontContent;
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
        ->and(StudioSetting::query()->value('hero_title'))->toBe($before);

    $first = contentSeeder()->run();
    expect($first->changes())->toBeGreaterThan(0)
        ->and(StudioSetting::query()->value('hero_title'))->toContain('Refreshment');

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
        'Refreshment made with care.',
        'Refreshment [[OWNER: confirm the name]]',
        File::get(database_path('content/vita-origin.content.json')),
    );
    File::put($path, $raw);

    expect(fn () => contentSeeder()->run(['path' => $path, 'strict' => true]))
        ->toThrow(RuntimeException::class);

    expect(StudioSetting::query()->value('hero_title'))->toBe($before);
});

it('installs missing Vita content without overwriting existing homepage settings', function () {
    seedEmptyStorefront();
    $studio = StudioSetting::current();
    $studio->update(['hero_title' => 'Our independent beverage brand']);

    $this->seed();

    expect($studio->refresh()->hero_title)->toBe('Our independent beverage brand');
});
