<?php

use App\Models\StudioSetting;
use App\Support\StudioAssistant;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['storefront_launch.assistant.enabled' => true]);
    $this->instance(StudioAssistant::class, new class extends StudioAssistant
    {
        protected function accessToken(): string
        {
            return 'test-server-token';
        }
    });
    seedPublishedStorefront();
    Http::preventStrayRequests();
});

it('shows the assistant across the public site and uses it for the chatbot showcase', function () {
    foreach (['/', '/about', '/contact', '/services/ai-chat-agent'] as $path) {
        $this->get($path)->assertOk()->assertSee('data-studio-agent', false)->assertDontSee('test-server-token');
    }
    $this->get('/services/ai-chat-agent')->assertSee('Try the AI assistant')->assertDontSee('data-offer-chat', false);
    config(['storefront_launch.assistant.enabled' => false]);
    $this->get('/')->assertDontSee('data-studio-agent', false);
    $this->postJson('/assistant/message', ['message' => 'Hello'])->assertServiceUnavailable();
    Http::assertNothingSent();
});

it('grounds replies in admin knowledge and passes a reviewable brief across turns', function () {
    $studio = StudioSetting::current();
    $form = $studio->only(['hero_eyebrow', 'hero_title', 'hero_body', 'intro', 'cta_title', 'cta_body', 'cta_label']);
    $this->actingAs(superAdmin())->put(route('studio-settings.update'), $form + [
        'assistant_knowledge' => ['business' => 'We work with independent furniture shops.'],
    ])->assertSessionHasNoErrors();

    $this->withCookie(config('session.cookie'), session()->getId())->withCredentials();
    $answer = fn (array $data) => ['candidates' => [['content' => ['parts' => [['text' => json_encode($data)]]]]]];
    $brief = 'Our furniture store wants help answering delivery questions.';
    Http::fakeSequence()
        ->push($answer(['message' => 'Which questions come up most?', 'action' => 'none', 'package' => '', 'brief' => '']))
        ->push($answer(['message' => 'Your draft is ready to review.', 'action' => 'brief', 'package' => 'discovery-call', 'brief' => $brief]));

    $this->postJson('/assistant/message', ['message' => 'We run a furniture shop.'])->assertOk();
    $turn = $this->postJson('/assistant/message', ['message' => 'Draft a brief for delivery questions.'])
        ->assertOk()->assertJsonPath('action.label', 'Review project brief');
    $this->get($turn->json('action.url'))->assertOk()->assertSee($brief)->assertSee('value="discovery-call" selected', false);
    $this->getJson('/assistant/conversation')->assertOk()->assertJsonCount(2, 'turns');
    Http::assertSent(fn (Request $r) => str_contains($r->url(), '/projects/vidgen-504817/locations/global/')
        && $r->hasHeader('Authorization', 'Bearer test-server-token')
        && str_contains($r['systemInstruction']['parts'][1]['text'], 'independent furniture shops')
        && str_contains($r['systemInstruction']['parts'][1]['text'], '$549')
        && count($r['contents']) === 3);
});

it('handles provider failure and rejects oversized input before the model is called', function () {
    Http::fake(['*' => Http::response([], 503)]);
    $this->postJson('/assistant/message', ['message' => str_repeat('a', 1001)])->assertUnprocessable();
    $this->postJson('/assistant/message', ['message' => 'Hello'])->assertServiceUnavailable()->assertJsonPath('start_url', route('storefront.inquiry'));
    $this->getJson('/assistant/conversation')->assertJsonCount(0, 'turns');
    Http::assertSentCount(1);
});
