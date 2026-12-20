<?php

use App\Models\Service;
use Database\Seeders\VitaOriginCatalogSeeder;

beforeEach(function () {
    seedPublishedStorefront();
    $this->seed(VitaOriginCatalogSeeder::class);
});

it('shows Vita-Origin product pages without public prices', function () {
    $product = Service::query()->where('slug', 'drinking-water')->firstOrFail();

    $this->get('/products/' . $product->slug)
        ->assertOk()
        ->assertSeeText('Drinking water')
        ->assertSeeText('Vita-Origin')
        ->assertDontSeeText('LamLab')
        ->assertDontSeeText('$299')
        ->assertDontSeeText('configured in the admin');
});

it('lists beverage product catalogue', function () {
    $this->get('/products')
        ->assertOk()
        ->assertSeeText('Drinking water')
        ->assertSeeText('Electrolyte drink')
        ->assertSeeText('Fruit juice')
        ->assertDontSeeText('LamLab')
        ->assertDontSeeText('Browse services');
});
