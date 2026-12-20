@extends('storefront.layouts.app', ['private' => true])

@section('content')
    <x-storefront.status-card heading="Unsubscribe from the newsletter?" icon="mail" tone="muted" kicker="Newsletter"
        :body="$subscriber->email . ' will stop receiving studio notes. Project and support emails are not affected.'">
        <form method="POST" action="{{ route('storefront.newsletter.unsubscribe.confirm', $subscriber->token) }}" class="status-action" data-loading-form>
            @csrf
            <button class="btn-primary" data-loading-text="Unsubscribing…">Unsubscribe</button>
        </form>
    </x-storefront.status-card>
@endsection
