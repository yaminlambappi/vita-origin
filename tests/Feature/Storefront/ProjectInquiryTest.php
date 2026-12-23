<?php

use App\Mail\ProjectLeadAcknowledgementMail;
use App\Mail\ProjectLeadReceivedMail;
use App\Models\ProjectLead;
use App\Models\Service;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => Mail::fake());

function inquiryPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Test Distributor',
        'email' => 'distributor@example.com',
        'phone' => '+1234567890',
        'company' => 'Example Distribution Co',
        'description' => 'We are interested in distributing Vita-Origin products in our region. We have a network of retail stores.',
        'website' => '',
        'form_token' => encrypt((string) (time() - 30)),
        'source_page' => '/products',
    ], $overrides);
}

beforeEach(function () {
    $this->seed();
});

it('renders the inquiry page with product selection', function () {
    Service::create(['name' => 'Packaged Water', 'slug' => 'packaged-water', 'published' => true, 'sort_order' => 1]);
    Service::create(['name' => 'Electrolyte Drink', 'slug' => 'electrolyte-drink', 'published' => true, 'sort_order' => 2]);
    
    $this->get('/start')
        ->assertOk()
        ->assertSee('Distribution details')
        ->assertSee('Product of interest')
        ->assertSee('Packaged Water')
        ->assertSee('Electrolyte Drink');
});

it('stores inquiry with selected product', function () {
    $service = Service::create(['name' => 'Packaged Water', 'slug' => 'packaged-water', 'published' => true, 'sort_order' => 1]);
    
    $this->post('/start', inquiryPayload(['service_id' => $service->id]))
        ->assertRedirect('/start')
        ->assertSessionHas('status');
    
    $lead = ProjectLead::sole();
    expect($lead->email)->toBe('distributor@example.com')
        ->and($lead->service_id)->toBe($service->id)
        ->and($lead->service_name)->toBe('Packaged Water')
        ->and($lead->company)->toBe('Example Distribution Co')
        ->and($lead->status)->toBe('new');
    
    Mail::assertQueued(ProjectLeadReceivedMail::class);
    Mail::assertSent(ProjectLeadAcknowledgementMail::class, fn ($mail) => $mail->hasTo('distributor@example.com'));
});

it('handles inquiry without product selection', function () {
    Service::create(['name' => 'Test Product', 'slug' => 'test-product', 'published' => true, 'sort_order' => 1]);
    
    $this->post('/start', inquiryPayload(['service_id' => '']))
        ->assertRedirect('/start')
        ->assertSessionHas('status');
    
    $lead = ProjectLead::sole();
    expect($lead->service_id)->toBeNull()
        ->and($lead->service_name)->toBeNull();
});

it('only shows published products', function () {
    Service::create(['name' => 'Published Product', 'slug' => 'published', 'published' => true, 'sort_order' => 1]);
    Service::create(['name' => 'Draft Product', 'slug' => 'draft', 'published' => false, 'sort_order' => 2]);
    
    $this->get('/start')
        ->assertSee('Published Product')
        ->assertDontSee('Draft Product');
});

it('validates inquiry submissions', function () {
    $this->post('/start', inquiryPayload(['email' => 'invalid', 'description' => 'too short']))
        ->assertSessionHasErrors(['email', 'description']);
    
    expect(ProjectLead::count())->toBe(0);
});

it('silently drops bot inquiry submissions', function () {
    $this->post('/start', inquiryPayload(['website' => 'http://spam.test']))
        ->assertSessionHasErrors('website');
    
    expect(ProjectLead::count())->toBe(0);
    Mail::assertNothingSent();
    Mail::assertNothingQueued();
});

it('flags link-heavy inquiries as spam', function () {
    $spamMessage = 'Visit http://a.test http://b.test http://c.test http://d.test for deals';
    
    $this->post('/start', inquiryPayload(['description' => $spamMessage]))
        ->assertRedirect('/start');
    
    expect(ProjectLead::sole()->status)->toBe('spam');
    Mail::assertNothingQueued();
});

it('pre-selects product from query parameter', function () {
    $service = Service::create(['name' => 'Packaged Water', 'slug' => 'packaged-water', 'published' => true, 'sort_order' => 1]);
    
    $response = $this->get('/start?product=packaged-water');
    
    $response->assertOk()
        ->assertSee('value="' . $service->id . '" selected', false);
});

it('rate limits the inquiry form', function () {
    foreach (range(1, 5) as $i) {
        $this->post('/start', inquiryPayload(['company' => "Company {$i}"]))->assertRedirect();
    }
    
    $this->post('/start', inquiryPayload())->assertStatus(429);
});

