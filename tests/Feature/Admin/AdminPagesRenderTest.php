<?php

use App\Models\ContactEnquiry;
use App\Models\Faq;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Post;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\VitaOriginCatalogSeeder;

it('renders the Vita-Origin admin screens', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(VitaOriginCatalogSeeder::class);
    $admin = User::where('userid', 'superadmin')->first();

    $service = Service::where('slug', 'drinking-water')->firstOrFail();
    $faq = Faq::factory()->create();
    $post = Post::factory()->create();
    $testimonial = Testimonial::factory()->create();
    $enquiry = ContactEnquiry::factory()->create();
    NewsletterSubscriber::factory()->create();
    $page = Page::first();

    $urls = [
        route('dashboard'),
        route('services.index'), route('services.edit', $service),
        route('service-categories.index'),
        route('project-leads.index'),
        route('studio-settings.edit'),
        route('items.index'),
        route('partners.index'),
        route('purchase-orders.index'),
        route('stock-balances.index'),
        route('lots.index'),
        route('recalls.index'),
        route('pages.index'), route('pages.edit', $page),
        route('faqs.index'), route('faqs.edit', $faq),
        route('posts.index'), route('posts.edit', $post),
        route('testimonials.index'), route('testimonials.edit', $testimonial),
        route('enquiries.index'), route('enquiries.show', $enquiry),
        route('newsletter-subscribers.index'),
        route('settings.edit'),
        route('users.index'),
    ];

    foreach ($urls as $url) {
        $this->actingAs($admin)->get($url)->assertOk();
    }

    foreach ([route('services.index'), route('project-leads.index'), route('enquiries.index')] as $url) {
        $this->actingAs($admin)->getJson($url)->assertOk()->assertJsonStructure(['data', 'recordsTotal']);
    }
});

it('shows operations menus and not Gumroad catalogue', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = User::where('userid', 'superadmin')->first();

    $this->actingAs($admin)->get(route('dashboard'))->assertOk()
        ->assertSee('Master data')
        ->assertSee('Procurement')
        ->assertSee('Inventory')
        ->assertDontSee('Gumroad');
});

it('keeps the log viewer and API docs private in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/log-viewer')->assertForbidden();
    $this->get('/docs/api')->assertForbidden();

    [$user, $role] = staffWithRole('user');
    $this->actingAs($user)->withSession(['role' => $role])->get('/docs/api')->assertForbidden();

    $this->actingAs(superAdmin())->get('/docs/api')->assertOk();
});
