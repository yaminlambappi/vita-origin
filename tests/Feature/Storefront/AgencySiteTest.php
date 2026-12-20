<?php

use App\Models\ProjectLead;
use App\Models\Service;
use Database\Seeders\VitaOriginCatalogSeeder;

it('publishes beverage products and distributor enquiry', function () {
    seedPublishedStorefront();
    $this->seed(VitaOriginCatalogSeeder::class);

    $this->get('/products')->assertOk()
        ->assertSeeText('Drinking water')
        ->assertSeeText('Electrolyte drink')
        ->assertSeeText('Fruit juice')
        ->assertDontSeeText('LamLab')
        ->assertDontSeeText('All services')
        ->assertDontSeeText('Custom Software Development');

    $this->get('/services')->assertRedirect('/products');

    $this->get('/portfolio')->assertRedirect('/about');

    $this->get('/start')->assertOk()
        ->assertSeeText('Distributor enquiry')
        ->assertDontSeeText('Book a free 20-minute call');
});

it('stores a distributor inquiry and ignores a hidden honeypot', function () {
    seedPublishedStorefront();
    $this->seed(VitaOriginCatalogSeeder::class);
    $service = Service::where('slug', 'drinking-water')->firstOrFail();

    $this->post('/start', [
        'name' => 'Ada Distributor',
        'email' => 'ada@example.com',
        'company' => 'North Line Retail',
        'service_id' => $service->id,
        'description' => 'We want to distribute drinking water in our territory. Please share pack sizes and commercial terms.',
        'budget' => '5k_15k',
        'timeline' => '1_3_months',
        'form_token' => encrypt((string) (time() - 10)),
    ])->assertRedirect('/start');

    $lead = ProjectLead::first();
    expect($lead->email)->toBe('ada@example.com')
        ->and($lead->status)->toBe('new');
});
