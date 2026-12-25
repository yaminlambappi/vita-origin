<?php

use App\Models\Service;

beforeEach(fn () => seedPublishedStorefront());

it('links each family to a filtered range, product and preselected enquiry', function () {
    $home = $this->get('/')->assertOk()->assertSee('data-journey', false)->assertDontSee('data-contour', false);
    foreach (['water' => 'drinking-water', 'electrolyte' => 'electrolyte-drink', 'juice' => 'fruit-juice'] as $family => $slug) {
        $product = Service::whereSlug($slug)->firstOrFail();
        $home->assertSee('/liquid/' . $family . '.webp')->assertSee('/products?family=' . $family);
        $this->get('/products?family=' . $family)->assertOk()->assertSee($product->url());
        $this->get($product->url())->assertOk()->assertSee('data-journey', false);
        $this->get('/start?product=' . $slug)->assertOk()->assertSee('value="' . $product->id . '" selected', false);
        $this->get('/contact?product=' . $slug)->assertOk()->assertSee('value="' . $product->name . '" selected', false);
    }
    $this->get('/products?family=juice')->assertDontSee('/products/drinking-water');
});

it('keeps unpublished drinks out of the animated journey', function () {
    Service::whereSlug('fruit-juice')->update(['is_published' => false]);
    $this->get('/')->assertOk()->assertDontSee('/liquid/juice.webp')->assertDontSee('/products/fruit-juice');
    $this->get('/products/fruit-juice')->assertNotFound();
});

it('keeps the design preview private in production while rendering beverage visuals', function () {
    $url = route('component-preview');
    $this->get($url)->assertRedirect(route('login'));
    [$staff, $role] = staffWithRole();
    $this->actingAs($staff)->withSession(['role' => $role])->get($url)->assertUnauthorized();
    $this->actingAs(superAdmin())->get($url)->assertOk()->assertSee('DEMO')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    auth()->guard('web')->logout();
    app()->detectEnvironment(fn () => 'production');
    foreach (['/', '/products', '/products/drinking-water', '/login'] as $path) {
        $this->get($path)->assertOk()->assertSee('/liquid/water.webp');
    }
    $this->actingAs(superAdmin())->get($url)->assertNotFound();
});
