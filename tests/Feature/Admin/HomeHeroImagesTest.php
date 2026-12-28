<?php

use App\Models\CmsPageRevision;
use App\Models\MediaAsset;
use App\Models\StudioSetting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('assets');
    $this->seed(DatabaseSeeder::class);
    $this->payload = StudioSetting::current()->only(['hero_title', 'hero_body', 'intro', 'cta_title', 'cta_label', 'cta_body']);
    $this->saveHome = route('cms.home.update');
});

it('publishes and resets individual home bottles with protected revision history', function () {
    $this->actingAs(superAdmin())->get(route('cms.home.edit'))->assertOk()
        ->assertSee('hero_water_image')->assertSee('hero_electrolyte_image')->assertSee('hero_juice_image');

    $this->put($this->saveHome, $this->payload + [
        'hero_water_image' => UploadedFile::fake()->image('water.png', 300, 800),
        'hero_water_image_alt' => 'Water bottle with a blue cap',
        'hero_juice_image' => new UploadedFile(public_path('liquid/juice.webp'), 'juice.webp', test: true),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $assets = MediaAsset::where('disk', 'assets')->get()->keyBy('file_name');
    $water = $assets['water.png'];
    $juice = $assets['juice.webp'];
    $revision = CmsPageRevision::where('page_key', 'home')->latest('id')->firstOrFail();
    expect($revision->payload['page_sections']['home_hero_images']['water']['uuid'])->toBe($water->uuid);
    expect($water->isInUse())->toBeTrue();
    $this->get('/')->assertOk()->assertSee($water->url())->assertSee($juice->url())
        ->assertSee('Water bottle with a blue cap')->assertSee('/liquid/electrolyte.webp');
    $this->get($water->url())->assertOk()->assertHeader('content-type', 'image/png');
    $this->get(strtok($water->url(), '?'))->assertForbidden();

    $this->put($this->saveHome, $this->payload + [
        'chapters' => ['water' => ['label' => 'Water']],
        'hero_water_image_alt' => 'Blue cap',
    ])->assertSessionHasNoErrors();
    $this->get('/')->assertSee($water->url())->assertSee('Blue cap')->assertSee($juice->url());

    $this->put($this->saveHome, $this->payload + ['remove_hero_water_image' => '1'])->assertSessionHasNoErrors();
    $this->get('/')->assertDontSee($water->uuid)->assertSee('/liquid/water.webp')->assertSee($juice->uuid);

    $this->post(route('cms.revisions.rollback', $revision))->assertRedirect();
    $this->get('/')->assertSee($water->uuid)->assertSee('Water bottle with a blue cap');
    Storage::disk('assets')->delete($water->path);
    $this->get('/')->assertDontSee($water->uuid)->assertSee('/liquid/water.webp');
});

it('keeps draft and invalid replacements out of the published hero', function () {
    $this->actingAs(superAdmin())->put($this->saveHome, $this->payload + [
        'publish_action' => 'draft',
        'hero_electrolyte_image' => UploadedFile::fake()->image('new.png'),
    ])->assertSessionHasNoErrors();
    $draft = CmsPageRevision::where('page_key', 'home')->where('status', 'draft')->firstOrFail();
    $uuid = $draft->payload['page_sections']['home_hero_images']['electrolyte']['uuid'];
    $this->get('/')->assertDontSee($uuid)->assertSee('/liquid/electrolyte.webp');

    $this->put($this->saveHome, $this->payload + [
        'hero_water_image' => UploadedFile::fake()->createWithContent('fake.png', 'invalid'),
        'hero_juice_image' => UploadedFile::fake()->image('oversized.png')->size(8193),
        'hero_electrolyte_image' => UploadedFile::fake()->image('new.png'),
        'remove_hero_electrolyte_image' => '1',
    ])->assertSessionHasErrors(['hero_water_image', 'hero_juice_image', 'hero_electrolyte_image']);
    expect(MediaAsset::where('disk', 'assets')->count())->toBe(1);

    $this->get(route('cms.home.edit', ['draft' => 1]))->assertOk()->assertSee($uuid);
    $this->put($this->saveHome, $this->payload + ['draft_id' => $draft->id])->assertSessionHasNoErrors();
    $this->get('/')->assertSee($uuid);
    $this->put($this->saveHome, $this->payload + ['draft_id' => $draft->id])->assertStatus(409);
});

it('rejects unauthorized hero uploads before writing any file', function () {
    [$user] = staffWithRole('no-cms');
    $this->actingAs($user)->put($this->saveHome, $this->payload + [
        'hero_water_image' => UploadedFile::fake()->image('blocked.png'),
    ])->assertUnauthorized();
    expect(Storage::disk('assets')->allFiles())->toBeEmpty();
});

it('uses the published family bottle across visitor pages, product fallbacks and cart updates', function () {
    $this->actingAs(superAdmin())->put($this->saveHome, $this->payload + [
        'hero_water_image' => UploadedFile::fake()->image('new-bottle.png', 300, 800),
        'hero_water_image_alt' => 'Blue cap bottle',
    ])->assertSessionHasNoErrors();
    $water = MediaAsset::where('file_name', 'new-bottle.png')->firstOrFail();
    $this->put($this->saveHome, $this->payload + [
        'hero_water_image' => UploadedFile::fake()->image('draft-bottle.png'),
        'publish_action' => 'draft',
    ])->assertSessionHasNoErrors();
    $draft = MediaAsset::where('file_name', 'draft-bottle.png')->firstOrFail();
    auth()->logout();

    $product = \App\Models\Service::where('slug', 'drinking-water')->firstOrFail();
    $product->update(['image_path' => 'liquid/water.webp', 'media_gallery' => null]);
    foreach (['/', '/about', '/products', $product->url(), '/dealership', '/login'] as $url) {
        $this->get($url)->assertOk()->assertSee($water->url())
            ->assertDontSee('liquid/water.webp')->assertDontSee($draft->uuid);
    }
    $this->get('/')->assertSee('liquid/electrolyte.webp')->assertSee('liquid/juice.webp');

    $this->postJson(route('storefront.cart.add'), [
        'item_id' => \App\Models\Item::where('sku', 'FG-WATER-500')->firstOrFail()->id,
        'quantity' => 1,
    ])->assertOk()->assertJsonPath('items.0.thumb', $water->url());
    foreach (['/order', '/checkout'] as $url) {
        $this->get($url)->assertOk()->assertSee($water->url())->assertDontSee('liquid/water.webp');
    }

    $product->update(['image_path' => 'services/individual.png']);
    foreach (['/products', $product->url()] as $url) {
        $this->get($url)->assertOk()->assertSee('/storage/services/individual.png')->assertSee($water->url());
    }
});
