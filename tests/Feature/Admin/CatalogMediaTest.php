<?php

use App\Models\Service;
use App\Support\CatalogMedia;
use Database\Seeders\VitaOriginCatalogSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('appends and manages mixed product media while carrying forward its old single image', function () {
    seedPublishedStorefront();
    $this->seed(VitaOriginCatalogSeeder::class);
    Storage::fake('public');
    $this->actingAs(superAdmin());

    $service = Service::query()->where('slug', 'drinking-water')->sole();
    $legacyPath = UploadedFile::fake()->image('legacy.jpg')->store('services', 'public');
    $service->update(['image_path' => $legacyPath]);
    $form = $service->only(['name', 'slug', 'summary', 'body', 'pricing_note', 'service_category_id', 'sort_order']) + ['is_published' => 1];

    $this->get(route('services.edit', $service))->assertOk()
        ->assertSee('name="media_files[]"', false);
    $this->put(route('services.update', $service), $form + ['media_files' => [
        UploadedFile::fake()->image('screen.png'),
        UploadedFile::fake()->create('walkthrough.webm', 100, 'video/webm'),
    ]])->assertSessionHasNoErrors();

    [$legacy, $image, $video] = $service->refresh()->mediaItems();
    expect($legacy['path'])->toBe($legacyPath);
    $this->get('/services/drinking-water')->assertOk()
        ->assertSee(CatalogMedia::url($legacy), false)
        ->assertSee(CatalogMedia::url($image), false)
        ->assertSee(CatalogMedia::url($video), false);

    $this->put(route('services.update', $service), $form + [
        'cover_media' => $video['id'],
        'remove_media_files' => [$legacy['id']],
    ])->assertSessionHasNoErrors();
    Storage::disk('public')->assertMissing($legacyPath)->assertExists([$image['path'], $video['path']]);
    expect($service->refresh()->mediaItems()[0]['id'])->toBe($video['id']);
});
