<section class="scene service-body offer-demo" aria-labelledby="offer-demo-title">
    <div class="container-page offer-split">
        <div>
            <h2 class="chapter-title" id="offer-demo-title">Your AI <em>in action</em></h2>
            <fieldset class="demo-prompts" hidden>
                <legend>Choose a visitor’s question to see a sample reply.</legend>
                @foreach ($offer['chat_examples'] as $example)
                    <label>
                        <input type="radio" name="demo-question" value="{{ $loop->index }}" @checked($loop->first) aria-controls="demo-reply-{{ $loop->index }}">
                        {{ $example['q'] }}
                    </label>
                @endforeach
            </fieldset>
        </div>
        <div class="demo-window">
            <div class="demo-caption"><x-storefront.service-symbol category="ai-agents" /> Sample conversation</div>
            <div aria-live="polite" aria-atomic="true">
                @foreach ($offer['chat_examples'] as $example)
                    <div class="demo-reply" id="demo-reply-{{ $loop->index }}">
                        <p><span class="sr-only">Visitor</span>{{ $example['q'] }}</p>
                        <p><span class="sr-only">Assistant</span>{{ $example['a'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
