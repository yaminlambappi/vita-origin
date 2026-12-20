@props(['icon' => 'search', 'title', 'body' => null])
@php
    $plate = [
        'search' => 'Search',
        'mail' => 'Correspondence',
        'book' => 'Journal',
        'chat' => 'Questions',
        'layers' => 'Services',
        'alert' => 'Notice',
    ][$icon] ?? 'Record';
@endphp
<div {{ $attributes->class('empty-plate') }}>
    <p class="caption">{{ $plate }}</p>
    <h2>{{ $title }}</h2>
    @if ($body)
        <p>{{ $body }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="empty-actions">{{ $slot }}</div>
    @endif
</div>
