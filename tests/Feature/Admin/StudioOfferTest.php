<?php

use App\Models\StudioOffer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('uses the shared datatable and Select2 controls in the offers admin', function () {
    seedPublishedStorefront();
    $this->actingAs(superAdmin())
        ->get('/admin/offers')
        ->assertOk()
        ->assertSee('id="offers_table"', false);

    $this->getJson('/admin/offers?draw=1&start=0&length=10')
        ->assertOk()
        ->assertJsonStructure([
            'draw',
            'recordsTotal',
            'recordsFiltered',
            'data' => [['offer', 'packages', 'sort_order', 'status', 'action']],
        ]);

    $this->get('/admin/offers/create')
        ->assertOk()
        ->assertSee('class="form-select select2" id="demo_category"', false)
        ->assertSee('class="form-select select2" id="artwork"', false)
        ->assertSee('class="form-select select2" id="orientation"', false);

    $offer = StudioOffer::firstOrFail();
    $this->get(route('offers.edit', $offer))
        ->assertOk()
        ->assertSee('name="media_files[]"', false)
        ->assertSee('form="delete-offer"', false);
});

it('publishes uploaded offer artwork and editable packages throughout the buying path', function () {
    seedEmptyStorefront();
    Storage::fake('public');
    $payload = [
        'slug' => 'studio-review', 'title' => 'See where visitors get stuck',
        'summary' => 'Walk through a real buying journey.', 'audience' => 'For independent shops.',
        'exclusions' => 'Implementation is separate.', 'features' => "Written report\nRecorded walkthrough",
        'steps' => [['title' => 'Review', 'body' => 'Bring the current site.']],
        'tiers' => [['name' => 'Studio review', 'price' => 325, 'summary' => 'A focused review.', 'delivery' => '4 days']],
        'demo_category' => 'Website walkthrough', 'artwork' => 'phase-fold.webp', 'is_published' => 1, 'sort_order' => 2,
    ];
    $this->get('/admin/offers/create')->assertRedirect('/login');
    $this->actingAs(superAdmin())->get('/admin/offers/create')->assertOk()->assertSee('Upload images and videos')->assertSee('Save offer');
    $this->post('/admin/offers', $payload + ['media' => UploadedFile::fake()->image('cover.jpg')->size(16 * 1024)])->assertSessionHasNoErrors();
    $offer = StudioOffer::where('slug', 'studio-review')->sole();
    $offer->forceFill(['detail_image_url' => '/img/studies/offer-detail.webp'])->save();
    $tier = $offer->tiers()->sole();
    Storage::disk('public')->assertExists($offer->media_path);
    foreach (['/', '/offers', '/offers/studio-review'] as $url) {
        $this->get($url)->assertOk()->assertSee($offer->mediaUrl())->assertSee('$325');
    }
    $this->get('/offers')->assertDontSee('/img/studies/offer-detail.webp')->assertSee('Website walkthrough');
    $this->get('/start?offer=' . $tier->booking_key)->assertSee('value="' . $tier->booking_key . '" selected', false);
    $payload['tiers'][0]['id'] = $tier->id;
    $payload['tiers'][0]['price'] = 375;
    $this->put('/admin/offers/' . $offer->id, $payload + ['remove_media' => 1])->assertSessionHasNoErrors();
    Storage::disk('public')->assertMissing($offer->media_path);
    $this->get('/offers/studio-review')->assertSee('$375')->assertSee('phase-fold.webp')->assertSee($tier->booking_key);
    $clip = UploadedFile::fake()->create('sample.mp4', 16 * 1024, 'video/mp4');
    $this->put('/admin/offers/' . $offer->id, $payload + ['media' => $clip, 'show_in_gallery' => 1, 'clip_duration' => '10s'])
        ->assertSessionHasNoErrors();
    $offer->refresh();
    $this->get('/demos')->assertSee($offer->mediaUrl())->assertSee('10s');
    $this->get('/demos?category=Website+walkthrough')->assertSee($offer->mediaUrl());
    $this->get('/offers/studio-review')->assertSee('<video', false);
    $payload['is_published'] = 0;
    $this->put('/admin/offers/' . $offer->id, $payload)->assertSessionHasNoErrors();
    $this->get('/offers/studio-review')->assertNotFound();
    $this->get('/sitemap.xml')->assertDontSee('/offers/studio-review');
    $this->get('/start')->assertDontSee($tier->booking_key);
    $this->delete('/admin/offers/' . $offer->id)->assertRedirect(route('offers.index'));
    $this->assertDatabaseMissing('offer_tiers', ['id' => $tier->id]);
    Storage::disk('public')->assertMissing($offer->media_path);
});

it('removes one package without changing the remaining booking key and saves the last removal as a draft', function () {
    seedPublishedStorefront();
    $offer = StudioOffer::where('slug', 'fix-it-fast')->sole();
    [$first, $second] = $offer->tiers;
    $form = $offer->only(['slug', 'title', 'summary', 'audience', 'exclusions', 'steps', 'faqs', 'demo_category', 'artwork', 'sort_order']) + [
        'features' => implode("\n", $offer->features),
    ];
    $edit = route('offers.edit', $offer);
    $update = route('offers.update', $offer);
    $this->actingAs(superAdmin())->get($edit)->assertOk()->assertSee('name="clear_packages"', false);

    $this->put($update, $form + ['is_published' => 1, 'tiers' => [1 => $second->toArray()]])
        ->assertSessionHasNoErrors();
    $this->assertDatabaseMissing('offer_tiers', ['id' => $first->id]);
    $this->assertDatabaseHas('offer_tiers', ['id' => $second->id, 'booking_key' => $second->booking_key, 'sort_order' => 0]);
    $this->get('/offers/fix-it-fast')->assertOk()->assertSee($second->booking_key)->assertDontSee($first->booking_key);

    $this->put($update, $form + ['is_published' => 0])->assertSessionHasErrors('tiers');
    $this->put($update, $form + ['is_published' => 1, 'clear_packages' => 1])->assertSessionHasErrors('tiers');
    $this->assertDatabaseHas('offer_tiers', ['id' => $second->id]);

    $draft = $form + ['is_published' => 0, 'clear_packages' => 1];
    $this->from($edit)->put($update, ['title' => ''] + $draft)->assertSessionHasErrors('title');
    $this->get($edit)->assertOk()->assertDontSee('name="tiers[0][id]"', false);
    $this->assertDatabaseHas('offer_tiers', ['id' => $second->id]);

    $this->put($update, $draft)->assertSessionHasNoErrors()->assertRedirect($edit);
    expect($offer->refresh()->is_published)->toBeFalse()->and($offer->tiers)->toBeEmpty();
    $this->get($edit)->assertOk()->assertDontSee('name="tiers[0][id]"', false);
    $this->get('/offers/fix-it-fast')->assertNotFound();
    $this->get('/start')->assertDontSee($second->booking_key);
    $this->get('/offers/starter-stack')->assertOk();
});
