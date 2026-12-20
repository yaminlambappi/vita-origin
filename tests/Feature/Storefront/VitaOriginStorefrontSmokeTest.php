<?php

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\VitaOriginCatalogSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(VitaOriginCatalogSeeder::class);
});

it('renders the Vita-Origin public site without LamLab branding', function () {
    $this->get('/')
        ->assertOk()
        ->assertSeeText('Vita-Origin')
        ->assertDontSeeText('LamLab')
        ->assertDontSeeText('Intelligence, Engineered')
        ->assertSeeText('Explore products');

    foreach (['/services', '/contact', '/faq', '/offers', '/start'] as $path) {
        $this->get($path)->assertOk()->assertDontSeeText('LamLab');
    }
});

it('redirects retired portfolio URLs to about', function () {
    $this->get('/portfolio')->assertRedirect('/about');
});
