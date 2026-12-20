<?php

use App\Models\StudioStudy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('manages study artwork through the studio menu and publishes cards across the storefront', function () {
    $this->seed();
    Storage::fake('public');

    $this->get(route('studio-studies.index'))->assertRedirect('/login');
    [$staff, $staffRole] = staffWithRole('user');
    $this->actingAs($staff)->withSession(['role' => $staffRole])->get(route('studio-studies.index'))->assertUnauthorized();

    [$admin, $adminRole] = staffWithRole('admin');
    $this->actingAs($admin)->withSession(['role' => $adminRole])->get(route('studio-studies.index'))->assertOk()
        ->assertSee('Studio Studies')->assertSee('id="studio_studies_table"', false);
    $this->getJson(route('studio-studies.index', ['draw' => 1, 'start' => 0, 'length' => 10]))->assertOk()
        ->assertJsonPath('recordsTotal', 5)->assertSee('Harmonic knot');
    $this->get(route('studio-studies.create'))->assertOk()->assertSee('New study');

    $draft = [
        'title' => 'Signal contours',
        'caption' => 'A study in balance',
        'alt_text' => 'A folded green thread',
        'image_source' => 'image',
        'sort_order' => 0,
        'is_published' => 0,
    ];

    $this->post(route('studio-studies.store'), $draft + ['image' => UploadedFile::fake()->image('study.png')])->assertSessionHasNoErrors();
    $study = StudioStudy::where('title', 'Signal contours')->sole();
    $oldPath = $study->image_path;
    Storage::disk('public')->assertExists($oldPath);
    $this->get(route('studio-studies.edit', $study))->assertOk()->assertSee('Current image');
    $this->get('/')->assertOk()->assertDontSee('Signal contours');

    $published = array_replace($draft, ['is_published' => 1]);
    $this->put(route('studio-studies.update', $study), $published)->assertSessionHasNoErrors();
    Storage::disk('public')->assertExists($oldPath);

    foreach (['/', '/about', '/portfolio'] as $path) {
        $this->get($path)->assertOk()->assertSee('A study in balance')
            ->assertSee('alt="A folded green thread"', false)
            ->assertSeeInOrder(['Signal contours', 'Harmonic knot']);
    }

    $this->put(route('studio-studies.update', $study), $published + ['image_url' => '/img/studies/phase-fold-640.webp'])->assertSessionHasNoErrors();
    expect($study->refresh()->image_path)->toBeNull();
    Storage::disk('public')->assertMissing($oldPath);

    $this->delete(route('studio-studies.destroy', $study))->assertRedirect(route('studio-studies.index'));
    $this->get('/')->assertOk()->assertDontSee('Signal contours')->assertSee('Harmonic knot');
    $this->seed();
    expect(StudioStudy::query()->count())->toBe(5);
});

it('rejects unsafe and missing images and supports linked studio media', function () {
    seedPublishedStorefront();
    $this->actingAs(superAdmin());

    $data = ['title' => 'External study', 'image_source' => 'image', 'sort_order' => 0];
    $this->post(route('studio-studies.store'), $data + ['image_url' => 'javascript:alert(1)'])->assertSessionHasErrors('image_url');
    $this->post(route('studio-studies.store'), $data)->assertSessionHasErrors('image');

    $this->post(route('studio-studies.store'), [
        'title' => 'Film study', 'image_source' => 'studio_film', 'sort_order' => 0, 'is_published' => 1,
    ])->assertSessionHasNoErrors();

    $this->get('/about')->assertOk()->assertSee('Film study')->assertSee('studio-film-still.webp');
});
