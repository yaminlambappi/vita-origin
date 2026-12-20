<h2 id="buyer-faq" class="chapter-title">{{ $studioCopy['faq_title'] }}</h2>
<div class="disclosure-set service-questions">
    @foreach ($bookingQuestions as $faq)
        <x-storefront.disclosure :question="$faq->question"><div>{{ \App\Support\Markdown::render($faq->answer) }}</div></x-storefront.disclosure>
    @endforeach
</div>
