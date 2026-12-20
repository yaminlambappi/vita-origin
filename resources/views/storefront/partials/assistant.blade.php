<div class="studio-agent" data-studio-agent data-endpoint="{{ route('storefront.assistant.message', [], false) }}" data-conversation="{{ route('storefront.assistant.conversation', [], false) }}" data-inquiry="{{ route('storefront.inquiry', [], false) }}" hidden>
    <div class="agent-nudge" data-agent-nudge hidden>
        <button type="button" data-open-assistant>{{ $studioCopy['assistant_welcome'] }}</button>
        <button type="button" data-dismiss-nudge aria-label="Dismiss welcome message">×</button>
    </div>
    <section id="studio-agent-panel" class="agent-panel" aria-labelledby="studio-agent-title" hidden>
        <header><img class="agent-mark" src="{{ asset('img/threads/knot-ink.svg') }}" width="32" height="32" alt=""><h2 id="studio-agent-title">{{ $studioCopy['assistant_title'] }}</h2><button type="button" data-agent-close aria-label="Close assistant">×</button></header>
        <div class="agent-scroll">
            <p class="agent-intro">{{ $studioCopy['assistant_intro'] }}</p>
            <div class="agent-prompts">
                @foreach (($studioSections['assistant_prompts'] ?? []) as $prompt)
                    <button type="button" data-agent-prompt>{{ $prompt['title'] }}</button>
                @endforeach
            </div>
            <div class="agent-log" role="log" aria-label="Conversation" aria-live="polite"></div>
            <p data-agent-status role="status"></p>
        </div>
        <form class="agent-compose">
            <label class="sr-only" for="agent-message">Message the studio assistant</label>
            <input id="agent-message" type="text" maxlength="1000" required autocomplete="off" placeholder="{{ $studioCopy['assistant_placeholder'] }}">
            <button type="submit">Send</button>
        </form>
        <small>{{ $studioCopy['assistant_notice'] }}</small>
    </section>
    <button type="button" class="agent-launch" data-agent-launch aria-expanded="false" aria-controls="studio-agent-panel"><img class="agent-mark" src="{{ asset('img/threads/knot-ink.svg') }}" width="32" height="32" alt=""> {{ $studioCopy['assistant_button'] }}</button>
</div>
