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

it('renders the agency admin screens', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = User::where('userid', 'superadmin')->first();

    $service = Service::firstOrFail();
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
        route('portfolio-profile.edit'),
        route('portfolio-skills.index'),
        route('work-experiences.index'),
        route('educations.index'),
        route('portfolio-projects.index'),
        route('studio-settings.edit'),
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

    foreach ([route('services.index'), route('project-leads.index'), route('portfolio-skills.index'), route('enquiries.index')] as $url) {
        $this->actingAs($admin)->getJson($url)->assertOk()->assertJsonStructure(['data', 'recordsTotal']);
    }
});

it('shows the studio menu and not the product catalogue', function () {
    $this->seed(DatabaseSeeder::class);
    $admin = User::where('userid', 'superadmin')->first();

    $this->actingAs($admin)->get(route('dashboard'))->assertOk()
        ->assertSee('Studio')
        ->assertSee('Services')
        ->assertDontSee('>Catalog<', false)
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
