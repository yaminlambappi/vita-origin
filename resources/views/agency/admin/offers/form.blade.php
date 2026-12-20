@extends('layouts.base')
@section('title', $offer->exists ? 'Edit offer' : 'Add offer')
@section('content')
<div class="card"><div class="card-body">
    <a href="{{ route('offers.index') }}">All offers</a>
    <h1 class="my-4">{{ $offer->exists ? 'Edit offer' : 'Add offer' }}</h1>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
    <form method="post" enctype="multipart/form-data" action="{{ $offer->exists ? route('offers.update',$offer) : route('offers.store') }}">
        @csrf @if($offer->exists) @method('PUT') @endif
        @foreach(['title'=>'Outcome headline','slug'=>'Public URL slug','summary'=>'Offer story','audience'=>'Who it helps','exclusions'=>'Outside the scope'] as $key=>$label)
            <label class="d-block mb-4">{{ $label }}<input class="form-control" name="{{ $key }}" value="{{ old($key,$offer->$key) }}" @readonly($key === 'slug' && $offer->exists) required></label>
        @endforeach
        <div class="mb-4">
            <label class="form-label" for="service_id">Linked service</label>
            <select class="form-select select2" id="service_id" name="service_id">
                <option value="">No linked service</option>
                @foreach ($services as $service)
                    <option value="{{ $service->id }}" @selected((string) old('service_id', $offer->service_id) === (string) $service->id)>{{ $service->name }} ({{ $service->slug }})</option>
                @endforeach
            </select>
        </div>
        <label class="d-block mb-4">Deliverables, one per line<textarea class="form-control" name="features" required>{{ old('features',implode("\n",$offer->features ?? [])) }}</textarea></label>
        <label class="d-block mb-4">Expected outcome (optional)<textarea class="form-control" name="outcome" maxlength="1000">{{ old('outcome', $offer->outcome) }}</textarea></label>
        <input type="hidden" name="chat_examples_present" value="1">
        <fieldset class="border rounded p-4 my-4">
            <legend class="fs-6">Email campaign copy</legend>
            <label class="d-block mb-3">Subject<input class="form-control" name="email_subject" value="{{ old('email_subject', $offer->email_subject) }}" maxlength="180"></label>
            <label class="d-block mb-3">Preview text<input class="form-control" name="email_preview" value="{{ old('email_preview', $offer->email_preview) }}" maxlength="250"></label>
            <label class="d-block mb-3">Body<textarea class="form-control" name="email_body" rows="5">{{ old('email_body', $offer->email_body) }}</textarea></label>
            <label class="d-block mb-3">Campaign CTA label<input class="form-control" name="campaign_cta_label" value="{{ old('campaign_cta_label', $offer->campaign_cta_label) }}" maxlength="80"></label>
            <label class="d-block mb-0">Campaign UTM query<input class="form-control" name="campaign_utm" value="{{ old('campaign_utm', $offer->campaign_utm) }}" maxlength="120" placeholder="utm_source=email&utm_medium=campaign&utm_campaign=..."></label>
        </fieldset>
        <div class="mb-4">
            <label class="form-label" for="demo_category">Sample category</label>
            @php($selectedCategory = old('demo_category', $offer->demo_category))
            <select class="form-select select2" id="demo_category" name="demo_category" data-tags="true" required>
                @foreach ($categories->push($selectedCategory)->filter()->unique()->sort() as $category)
                    <option value="{{ $category }}" @selected($selectedCategory === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-4">
            <label class="form-label" for="artwork">Default artwork</label>
            <select class="form-select select2" id="artwork" name="artwork">@foreach(\App\Models\StudioOffer::ARTWORK as $file=>$label)<option value="{{ $file }}" @selected(old('artwork',$offer->artwork)===$file)>{{ $label }}</option>@endforeach</select>
        </div>
        <x-admin.catalog-media-fields :items="$offer->mediaItems()" :title="$offer->title ?? 'Offer'" />
        <fieldset class="border rounded p-4 my-4"><legend class="fs-6">Sample work gallery</legend>
            <label class="d-block mb-3"><input type="hidden" name="show_in_gallery" value="0"><input type="checkbox" name="show_in_gallery" value="1" @checked(old('show_in_gallery',$offer->show_in_gallery))> List the first MP4 as sample work</label>
            <label>Clip duration<input class="form-control" name="clip_duration" placeholder="15s" value="{{ old('clip_duration',$offer->clip_duration) }}"></label>
            <label class="form-label" for="orientation">Cover and clip orientation</label>
            <select class="form-select select2" id="orientation" name="orientation">@foreach(['landscape','portrait'] as $orientation)<option @selected(old('orientation',$offer->orientation)===$orientation)>{{ $orientation }}</option>@endforeach</select>
        </fieldset>
        @foreach([
            'tiers'=>['Package',['name'=>'Package name','format'=>'Format (optional)','summary'=>'Outcome','price'=>'Price in USD','monthly'=>'Monthly USD (optional)','monthly_details'=>'What the monthly fee covers (optional)','from'=>'Starting price','delivery'=>'Delivery time'], old('clear_packages') ? [] : ($offer->exists ? $offer->tiers->toArray() : [[]])],
            'steps'=>['Step',['title'=>'Title','body'=>'What happens','timeframe'=>'Timing (optional)'], $offer->steps ?? [[]]],
            'chat_examples'=>['Example',['q'=>'Visitor question','a'=>'Sample assistant reply'], old('chat_examples_present') ? [] : ($offer->chat_examples ?? [])],
            'faqs'=>['Question',['q'=>'Question','a'=>'Answer'], $offer->faqs ?? []],
        ] as $group=>[$label,$fields,$rows])
            <section class="mb-6" data-group="{{ $group }}">
                <h2>{{ ['tiers'=>'Pricing packages','steps'=>'Process','chat_examples'=>'Chat preview (optional, up to 6 examples)','faqs'=>'Questions'][$group] }}</h2>
                @if ($group === 'tiers')
                    <input type="hidden" name="clear_packages" value="1" disabled>
                    <p class="form-text">Package changes take effect when you save the offer.</p>
                    <p class="alert alert-warning" role="status" data-empty-packages hidden>
                        With no packages, this offer will be saved as a draft and hidden from the storefront. Add a package to publish it.
                    </p>
                @endif
                <div data-rows>@foreach(old($group,$rows) as $index=>$row)
                    @include('agency.admin.offers.row')
                @endforeach</div>
                <template>@include('agency.admin.offers.row',['index'=>'__index__','row'=>[]])</template>
                <button type="button" class="btn btn-light-primary" data-add>Add {{ strtolower($label) }}</button>
            </section>
        @endforeach
        <label class="d-block mb-4">Display order<input class="form-control" type="number" min="0" name="sort_order" value="{{ old('sort_order',$offer->sort_order ?? 0) }}"></label>
        <label class="d-block mb-4"><input type="hidden" name="is_published" value="0"><input type="checkbox" name="is_published" value="1" @checked(old('is_published',$offer->is_published))> Published</label>
        <x-admin.form-actions save-label="Save offer" :delete-form="$offer->exists ? 'delete-offer' : null" delete-label="Delete offer" />
    </form>
    @if($offer->exists)
        <form method="POST" id="delete-offer" action="{{ route('offers.destroy', $offer) }}" onsubmit="return confirm('Delete this offer and its packages? Existing inquiries will be kept.')">
            @csrf @method('DELETE')
        </form>
    @endif
</div></div>
<script>
document.querySelectorAll('[data-group]').forEach(group => {
    let next = Math.max(-1, ...Array.from(group.querySelectorAll('[data-row] input[name]'), input => Number(input.name.match(/\[(\d+)\]/)?.[1] ?? -1))) + 1;
    const rows = group.querySelector('[data-rows]');
    const add = group.querySelector('[data-add]');
    const clear = group.querySelector('[name="clear_packages"]');
    const published = clear?.form.querySelector('[type="checkbox"][name="is_published"]');
    let wasPublished = published?.checked;

    function syncPackages() {
        if (!clear) return;
        const empty = !rows.querySelector('[data-row]');
        clear.disabled = !empty;
        group.querySelector('[data-empty-packages]').hidden = !empty;
        if (empty && !published.disabled) {
            wasPublished = published.checked;
            published.checked = false;
        } else if (!empty && published.disabled) {
            published.checked = wasPublished;
        }
        published.disabled = empty;
    }

    syncPackages();
    group.addEventListener('click', event => {
        if (event.target.closest('[data-remove]')) {
            const row = event.target.closest('[data-row]');
            const focusTarget = row.nextElementSibling?.querySelector('[data-remove]') ?? add;
            row.remove();
            syncPackages();
            focusTarget.focus();
        } else if (event.target.closest('[data-add]')) {
            const row = group.querySelector('template').content.cloneNode(true);
            row.querySelectorAll('[name]').forEach(input => input.name = input.name.replace('__index__', next));
            rows.append(row);
            next++;
            syncPackages();
            rows.lastElementChild.querySelector('input:not([type="hidden"])')?.focus();
        }
    });
});
</script>
@endsection
