<?php

use App\Models\StudioSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('publishes, retains, replaces and resets the homepage background video', function () {
    seedEmptyStorefront();
    Storage::fake('public');
    $this->actingAs(superAdmin());
    $studio = StudioSetting::current();
    $form = $studio->only(['hero_eyebrow', 'hero_title', 'hero_body', 'intro', 'cta_title', 'cta_body', 'cta_label']);
    $update = fn (array $changes) => $this->put(route('studio-settings.update'), $form + $changes);
    $upload = fn () => UploadedFile::fake()->create('clip.mp4', 1024, 'video/mp4');

    $update(['hero_video' => $upload()])->assertSessionHasNoErrors();
    $first = $studio->refresh()->hero_video_path;
    Storage::disk('public')->assertExists($first);
    $this->get('/')->assertOk()->assertSee($studio->heroVideoUrl());

    $update([])->assertSessionHasNoErrors();
    $update(['hero_video' => UploadedFile::fake()->create('bad.txt', 1, 'text/plain')])->assertSessionHasErrors('hero_video');
    expect($studio->refresh()->hero_video_path)->toBe($first);

    $update(['hero_video' => $upload()])->assertSessionHasNoErrors();
    $second = $studio->refresh()->hero_video_path;
    Storage::disk('public')->assertMissing($first)->assertExists($second);

    $update(['reset_hero_video' => 1])->assertSessionHasNoErrors();
    Storage::disk('public')->assertMissing($second);
    expect($studio->refresh()->hero_video_path)->toBeNull();
    $this->get('/')->assertOk()->assertDontSee('data-hero-video', false);
});

it('uploads images for homepage copy and dynamic sections', function () {
    seedEmptyStorefront();
    Storage::fake('public');
    $this->actingAs(superAdmin());

    $studio = StudioSetting::current();
    $form = $studio->only(['hero_eyebrow', 'hero_title', 'hero_body', 'intro', 'cta_title', 'cta_body', 'cta_label']);
    $this->get(route('studio-settings.edit'))->assertOk()
        ->assertSee('name="page_copy_uploads[studio_film_poster]"', false)
        ->assertSee('name="page_copy_uploads[services_directory_image]"', false)
        ->assertSee('name="page_section_uploads[start_here][__ROW__][image]"', false)
        ->assertSee('name="page_section_uploads[fan][__ROW__][image]"', false)
        ->assertSee('name="page_section_uploads[menu_images][__ROW__][image]"', false)
        ->assertSee('name="page_section_uploads[demos][__ROW__][poster]"', false);

    $this->put(route('studio-settings.update'), $form + [
        'page_sections_present' => 1,
        'page_sections' => [
            'start_here' => [[
                'title' => 'Start here',
                'caption' => 'Automate the repeat work.',
                'url' => '/contact',
                'image' => '',
            ]],
        ],
        'page_copy' => ['studio_film_poster' => '/img/studies/studio-film-still.webp'],
        'page_copy_uploads' => [
            'studio_film_poster' => UploadedFile::fake()->image('poster.png', 120, 80),
        ],
        'page_section_uploads' => [
            'start_here' => [
                0 => ['image' => UploadedFile::fake()->image('start-here.webp', 640, 480)],
            ],
        ],
    ])->assertSessionHasNoErrors();

    $studio->refresh();
    $posterUrl = $studio->page_copy['studio_film_poster'];
    $startImageUrl = $studio->page_sections['start_here'][0]['image'];
    $previousFiles = Storage::disk('public')->allFiles('studio-content/images');
    expect($posterUrl)->toStartWith(Storage::disk('public')->url('studio-content/images/'));
    expect($startImageUrl)->toStartWith(Storage::disk('public')->url('studio-content/images/'));
    $this->get('/')->assertOk()->assertSee($startImageUrl, false);

    $this->put(route('studio-settings.update'), $form + [
        'page_sections_present' => 1,
        'page_sections' => [
            'start_here' => [[
                'title' => 'Start here',
                'caption' => 'Automate the repeat work.',
                'url' => '/contact',
                'image' => $startImageUrl,
            ]],
        ],
        'page_copy' => ['studio_film_poster' => $posterUrl],
        'page_copy_uploads' => [
            'studio_film_poster' => UploadedFile::fake()->image('poster-replacement.png', 120, 80),
        ],
        'page_section_uploads' => [
            'start_here' => [
                0 => ['image' => UploadedFile::fake()->image('start-here-replacement.webp', 640, 480)],
            ],
        ],
    ])->assertSessionHasNoErrors();

    foreach ($previousFiles as $path) {
        Storage::disk('public')->assertMissing($path);
    }
    expect(Storage::disk('public')->allFiles('studio-content/images'))->toHaveCount(2);
});
