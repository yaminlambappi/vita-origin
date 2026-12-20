<x-mail::message>
# {{ $product->name }} {{ $version->version }}

A new version of a product you own is available.

@if ($version->release_notes)
**What's new**

{!! \App\Support\Markdown::render($version->release_notes) !!}
@endif

<x-mail::button :url="$libraryUrl">
Download the update
</x-mail::button>

The latest files are also available through your original Gumroad receipt.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
