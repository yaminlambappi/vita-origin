@php
    $assistantEnabled = \App\Support\StudioAssistant::enabled();
    $chatbotEnabled = ! $assistantEnabled && \App\Support\StudioChatbot::enabled();
@endphp
@if ($chatbotEnabled)
    @push('head')
        <script type="module" src="{{ asset('js/storefront-chatbot.js') }}"></script>
    @endpush
@endif

<section class="scene service-body" data-palette="paper" aria-labelledby="chatbot-demo-title">
    <div class="container-page">
        <div class="service-side max-w-xl">
            <h2 class="eyebrow" id="chatbot-demo-title">{{ $studioCopy['assistant_demo_title'] }}</h2>
            @if ($chatbotEnabled)
                <p class="service-price" id="chatbot-help">{{ $studioCopy['assistant_demo_help'] }}</p>
                <form method="POST" action="{{ route('storefront.chatbot') }}" class="brief-form" data-offer-chat hidden>
                    @csrf
                    <label class="eyebrow" for="chatbot-message">Your question</label>
                    <textarea id="chatbot-message" name="message" class="input" aria-describedby="chatbot-help" required maxlength="300" rows="2"></textarea>
                    <button type="submit" class="transmit"><span>Send question</span><i aria-hidden="true"></i></button>
                    <p class="brief-help" role="status" data-chat-status></p>
                    <ol class="cut-list" role="log" aria-label="Chat transcript" data-chat-log hidden></ol>
                </form>
                <noscript><p>Enable JavaScript to try the demo.</p></noscript>
            @elseif ($assistantEnabled)
                <p class="service-price">{{ $studioCopy['assistant_demo_invite'] }}</p>
                <button type="button" class="transmit" data-open-assistant>Try the AI assistant</button>
            @else
                <p class="service-price">{{ \App\Support\StudioChatbot::UNAVAILABLE }}</p>
            @endif
            <a class="text-link" href="{{ route('storefront.inquiry') }}">{{ $studioCopy['inquiry_title'] }}</a>
        </div>
    </div>
</section>
