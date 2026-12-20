<?php

use App\Models\StudioSetting;

it('publishes saved storefront content across pages while keeping untouched content', function () {
    seedPublishedStorefront();
    config(['storefront_launch.insights_enabled' => true, 'storefront_launch.assistant.enabled' => true]);

    $studio = StudioSetting::current();
    $originalFilm = $studio->page_copy['studio_film_url'];
    $originalSteps = $studio->process_steps;
    $form = $studio->only(['hero_eyebrow', 'hero_title', 'hero_body', 'intro', 'cta_title', 'cta_body', 'cta_label']);

    $this->actingAs(superAdmin())->put(route('studio-settings.update'), $form + [
        'founding_spots_remaining' => 2,
        'page_copy' => [
            'brand_line' => 'Precision for your team',
            'about_studio_title' => 'Meet your software partner',
            'journal_title' => 'Engineering notes',
            'contact_lead' => 'Tell us what is slowing you down.',
            'offers_featured_slug' => 'fix-it-fast',
            'studio_film_poster' => '/img/studies/custom-studio-poster.webp',
        ],
        'page_sections' => [
            'start_here' => [['title' => 'Automate the weekly report', 'url' => '/services/ai-automation']],
            'primary_links' => [['title' => 'Meet the engineer', 'url' => '/portfolio']],
            'fan' => [],
            'assistant_prompts' => [['title' => 'Help my team automate intake']],
        ],
    ])->assertSessionHasNoErrors();

    $this->get('/')->assertOk()
        ->assertSee('Precision for your team')
        ->assertSee('Meet the engineer')
        ->assertSee('Automate the weekly report')
        ->assertSee('Intelligence, Engineered')
        ->assertSee('/img/studies/custom-studio-poster.webp')
        ->assertSee('Help my team automate intake')
        ->assertSee('2 founding spots left')
        ->assertDontSee('data-studio-fan', false);
    $this->get('/about')->assertOk()->assertSee('Meet your software partner')->assertSee($originalFilm);
    $this->get('/blog')->assertOk()->assertSee('Engineering notes');
    $this->get('/contact')->assertOk()->assertSee('Tell us what is slowing you down.');

    expect($studio->refresh()->process_steps)->toBe($originalSteps);
    seedPublishedStorefront(replace: false);
    expect($studio->refresh()->page_copy['brand_line'])->toBe('Precision for your team')
        ->and((int) $studio->founding_spots_remaining)->toBe(2);
});

it('rejects unsafe destinations in storefront lists and media', function () {
    $this->seed();
    $studio = StudioSetting::current();
    $form = $studio->only(['hero_eyebrow', 'hero_title', 'hero_body', 'intro', 'cta_title', 'cta_body', 'cta_label']);

    $this->actingAs(superAdmin())->put(route('studio-settings.update'), $form + [
        'page_copy' => ['studio_film_url' => 'javascript:alert(1)'],
        'page_sections' => ['primary_links' => [['title' => 'Invalid', 'url' => '//example.com']]],
    ])->assertSessionHasErrors(['page_copy.studio_film_url', 'page_sections.primary_links.0.url']);
});
