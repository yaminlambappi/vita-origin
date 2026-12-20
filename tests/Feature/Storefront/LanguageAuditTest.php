<?php

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\VitaOriginCatalogSeeder;

/**
 * AGENTS.md §2.6.1 — forbidden agency/tech and developer placeholder copy
 * must not appear on rendered public pages.
 */
it('keeps public pages free of agency vocabulary and developer placeholders', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(VitaOriginCatalogSeeder::class);

    $forbidden = [
        'Full service directory',
        'All services',
        'Explore service',
        'Browse services',
        'Filter services',
        'configured in the admin',
        'admin panel',
        'lorem ipsum',
        'coming soon',
        'Intelligence, Engineered',
        'Custom Software Development',
        'book a demo',
        'digital transformation',
        'AI-powered',
        'Start a project',
    ];

    foreach (['/', '/products', '/products/drinking-water', '/contact', '/faq', '/start'] as $path) {
        $response = $this->get($path)->assertOk();
        foreach ($forbidden as $phrase) {
            $response->assertDontSeeText($phrase);
        }
        $response->assertDontSeeText('LamLab');
    }

    $this->get('/')->assertSeeText('View product')->assertSeeText('All products');
    $this->get('/services')->assertRedirect('/products');
});
