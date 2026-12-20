<?php

use App\Models\PortfolioProfile;
use App\Models\ProjectLead;
use App\Models\Service;

it('publishes the software services and the engineer portfolio', function () {
    seedPublishedStorefront();
    $this->get('/services')->assertOk()
        ->assertSee('Custom Software Development')
        ->assertSee('AI Chat Agent for your Website')
        ->assertDontSee('clients served');

    $this->get('/portfolio')->assertOk()
        ->assertSee('Md. Yamin Lam Bappi')
        ->assertSee('Laravel')
        ->assertDontSee('years of experience');

    $this->get('/start')->assertOk()->assertSee('Book a free 20-minute call');
});

it('stores a project inquiry and ignores a hidden honeypot', function () {
    seedPublishedStorefront();
    $service = Service::where('slug', 'custom-software-development')->first();

    $this->post('/start', [
        'name' => 'Ada Client',
        'email' => 'ada@example.com',
        'company' => 'North Line',
        'service_id' => $service->id,
        'description' => 'We need a client portal for an existing Laravel application, with authentication and a small API.',
        'budget' => '5k_15k',
        'timeline' => '1_3_months',
        'form_token' => encrypt((string) (time() - 10)),
    ])->assertRedirect('/start');

    $lead = ProjectLead::first();
    expect($lead->email)->toBe('ada@example.com')
        ->and($lead->service_name)->toBe('Custom Software Development')
        ->and($lead->status)->toBe('new');
});

it('lets an admin create the first public portfolio profile', function () {
    seedEmptyStorefront();
    $this->actingAs(superAdmin())->get('/admin/portfolio-profile')->assertOk();
    $this->get('/portfolio')->assertNotFound();

    $this
        ->put('/admin/portfolio-profile', [
            'name' => 'Md. Yamin Lam Bappi',
            'title' => 'Software Engineer',
            'introduction' => 'I build and maintain software for the studio.',
            'is_published' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

    expect(PortfolioProfile::current()->fresh()->title)->toBe('Software Engineer');
    $this->get('/portfolio')->assertSee('Software Engineer');
});
