<?php

use App\Models\Service;
use App\Models\StudioOffer;
use App\Support\CatalogMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('publishes only the selected offer cover on cards and keeps the remaining uploads on its detail page', function () {
    seedPublishedStorefront();
    Storage::fake('public');
    $this->actingAs(superAdmin());

    $offer = StudioOffer::query()->where('slug', 'starter-stack')->sole();
    $offer->forceFill(['detail_image_url' => '/img/studies/retired-offer-hover.webp'])->save();
    $form = $offer->only(['slug', 'title', 'summary', 'audience', 'exclusions', 'steps', 'faqs', 'demo_category', 'artwork', 'sort_order', 'orientation']) + [
        'features' => implode("\n", $offer->features),
        'tiers' => $offer->tiers->toArray(),
        'is_published' => 1,
        'show_in_gallery' => 1,
        'clip_duration' => '10s',
    ];

    $this->put(route('offers.update', $offer), $form + ['media_files' => [
        UploadedFile::fake()->image('first.jpg'),
        UploadedFile::fake()->image('second.png'),
        UploadedFile::fake()->create('sample.mp4', 100, 'video/mp4'),
    ]])->assertSessionHasNoErrors();

    [$first, $second, $video] = $offer->refresh()->mediaItems();
    $this->get('/offers')->assertOk()
        ->assertSee(CatalogMedia::url($first), false)
        ->assertDontSee(CatalogMedia::url($second), false)
        ->assertDontSee('specimen-reveal', false)
        ->assertDontSee('/img/studies/retired-offer-hover.webp', false);
    $this->get('/offers/starter-stack')->assertOk()
        ->assertSee(CatalogMedia::url($second), false)
        ->assertSee(CatalogMedia::url($video), false);
    $this->get('/demos')->assertSee(CatalogMedia::url($video), false);

    $this->put(route('offers.update', $offer), $form + [
        'remove_media_files' => [$video['id']],
        'media_files' => [UploadedFile::fake()->image('failed.jpg')],
    ])->assertSessionHasErrors('media_files');
    expect($offer->refresh()->mediaItems())->toHaveCount(3);
    expect(Storage::disk('public')->allFiles('offers'))->toHaveCount(3);

    $this->put(route('offers.update', $offer), $form + [
        'cover_media' => $second['id'],
        'remove_media_files' => [$first['id']],
        'media_descriptions' => [$second['id'] => 'Selected offer cover'],
    ])->assertSessionHasNoErrors();
    expect($offer->refresh()->mediaItems()[0]['id'])->toBe($second['id']);
    Storage::disk('public')->assertMissing($first['path'])->assertExists([$second['path'], $video['path']]);
    $this->get('/offers')->assertSee(CatalogMedia::url($second), false)->assertDontSee(CatalogMedia::url($first), false);
});

it('appends and manages mixed service media while carrying forward its old single image', function () {
    seedPublishedStorefront();
    Storage::fake('public');
    $this->actingAs(superAdmin());

    $service = Service::query()->where('slug', 'ai-chat-agent')->sole();
    $legacyPath = UploadedFile::fake()->image('legacy.jpg')->store('services', 'public');
    $service->update(['image_path' => $legacyPath]);
    $form = $service->only(['name', 'slug', 'summary', 'body', 'pricing_note', 'service_category_id', 'sort_order']) + ['is_published' => 1];

    $this->get(route('services.edit', $service))->assertOk()
        ->assertSee('name="media_files[]"', false)->assertSee('form="delete-service"', false);
    $this->put(route('services.update', $service), $form + ['media_files' => [
        UploadedFile::fake()->image('screen.png'),
        UploadedFile::fake()->create('walkthrough.webm', 100, 'video/webm'),
    ]])->assertSessionHasNoErrors();

    [$legacy, $image, $video] = $service->refresh()->mediaItems();
    expect($legacy['path'])->toBe($legacyPath);
    $this->get('/services/ai-chat-agent')->assertOk()
        ->assertSee(CatalogMedia::url($legacy), false)
        ->assertSee(CatalogMedia::url($image), false)
        ->assertSee(CatalogMedia::url($video), false);

    $this->put(route('services.update', $service), $form + [
        'cover_media' => $video['id'],
        'remove_media_files' => [$legacy['id']],
    ])->assertSessionHasNoErrors();
    Storage::disk('public')->assertMissing($legacyPath)->assertExists([$image['path'], $video['path']]);
    expect($service->refresh()->mediaItems()[0]['id'])->toBe($video['id'])
        ->and($service->imageUrl())->toBe(CatalogMedia::url($image));
    $this->get('/')->assertSee(CatalogMedia::url($video), false)->assertDontSee(CatalogMedia::url($legacy), false);

    $this->delete(route('services.destroy', $service))->assertRedirect(route('services.index'));
    Storage::disk('public')->assertMissing([$image['path'], $video['path']]);
});
