@php
    $whatsappDigits = preg_replace('/\D+/', '', (string) ($store->whatsapp_number ?? ''));
@endphp
@if ($store->contact_email || $store->phone || $whatsappDigits)
    <ul class="desk-list">
        @if ($store->contact_email && !str_ends_with($store->contact_email, '.local'))
            <li><a href="mailto:{{ $store->contact_email }}">{{ $store->contact_email }}</a></li>
        @endif
        @if ($store->phone)
            <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $store->phone) }}">{{ $store->phone }}</a></li>
        @endif
        @if ($whatsappDigits)
            <li><a href="https://wa.me/{{ $whatsappDigits }}">WhatsApp</a></li>
        @endif
    </ul>
@endif
