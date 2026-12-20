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

    foreach (['/products', '/contact', '/faq', '/offers', '/start'] as $path) {
        $this->get($path)->assertOk()->assertDontSeeText('LamLab');
    }

    $this->get('/')
        ->assertDontSeeText('Full service directory')
        ->assertDontSeeText('All services')
        ->assertDontSeeText('Explore service')
        ->assertDontSeeText('configured in the admin')
        ->assertSeeText('Full product catalogue')
        ->assertSeeText('All products')
        ->assertSeeText('View product');

    $this->get('/services')->assertRedirect('/products');
});

it('redirects retired portfolio URLs to about', function () {
    $this->get('/portfolio')->assertRedirect('/about');
});
