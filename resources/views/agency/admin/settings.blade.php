@extends('layouts.base')
@section('title', 'Storefront content')
@php $breadcrumb = [['title' => 'Studio'], ['title' => 'Storefront content']]; @endphp
@section('content')
    <div class="row"><div class="col-lg-10 offset-lg-1"><x-alert /><div class="card"><div class="card-body">
        <form method="POST" enctype="multipart/form-data" action="{{ route('studio-settings.update') }}">
            @csrf @method('PUT')
            <div class="mb-5">
                <label class="form-label" for="hero_video">Hero background video</label>
                @if ($videoUrl = $studio->heroVideoUrl())
                    <video class="d-block rounded mb-3 w-100" style="max-width: 28rem" src="{{ $videoUrl }}" controls muted playsinline preload="metadata" aria-label="Current hero background video"></video>
                @endif
                <input type="file" class="form-control" id="hero_video" name="hero_video" accept="video/mp4,video/webm" aria-describedby="hero_video_help">
                <div class="form-text" id="hero_video_help">Upload an MP4 or WebM up to 36 MB. The homepage plays it silently on a loop.</div>
                @include('admin.partials.field-error', ['name' => 'hero_video'])
                @if ($studio->hero_video_path)
                    <label class="form-check mt-2"><input class="form-check-input" type="checkbox" name="reset_hero_video" value="1"> Remove the uploaded homepage video</label>
                @endif
            </div>
            @foreach (['hero_eyebrow' => 'Eyebrow', 'hero_title' => 'Hero title', 'cta_title' => 'CTA title', 'cta_label' => 'CTA button', 'seo_title' => 'SEO title'] as $name => $label)
                <div class="mb-4"><label class="form-label" for="{{ $name }}">{{ $label }}</label>
                    <input class="form-control" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $studio->$name) }}"></div>
            @endforeach
            @foreach (['hero_body' => 'Hero text', 'intro' => 'Introduction', 'cta_body' => 'CTA text', 'seo_description' => 'SEO description'] as $name => $label)
                <div class="mb-4"><label class="form-label" for="{{ $name }}">{{ $label }}</label>
                    <textarea class="form-control" id="{{ $name }}" name="{{ $name }}" rows="3">{{ old($name, $studio->$name) }}</textarea></div>
            @endforeach
            <fieldset class="mt-6" id="assistant-knowledge">
                <legend>AI assistant knowledge</legend>
                <p>Published offers, prices, services and FAQs are included automatically. Add visitor-facing guidance here. Do not enter credentials or private client information.</p>
                @foreach (\App\Models\StudioSetting::KNOWLEDGE_FIELDS as $key => $label)
                    <label class="d-block mb-4">{{ $label }}
                        <textarea class="form-control" name="assistant_knowledge[{{ $key }}]" rows="3" maxlength="6000">{{ old('assistant_knowledge.'.$key, $studio->assistant_knowledge[$key] ?? '') }}</textarea>
                    </label>
                    @include('admin.partials.field-error', ['name' => 'assistant_knowledge.'.$key])
                @endforeach
            </fieldset>
            <label class="d-block mb-4">Founding spots remaining
                <input class="form-control" type="number" min="0" max="255" name="founding_spots_remaining" value="{{ old('founding_spots_remaining', $studio->founding_spots_remaining) }}">
            </label>
            @include('admin.partials.field-error', ['name' => 'founding_spots_remaining'])
            <h3 class="h5 mt-6">Storefront copy and media</h3>
            <p>Use <code>:brand</code> for the current brand name and <code>:service_count</code> in the services introduction.</p>
            @foreach (collect($copyFields)->groupBy(fn ($text, $key) => Str::before($key, '_'), preserveKeys: true)->sortKeys() as $group => $fields)
                <details class="border rounded p-3 mb-3" @if (collect($fields)->keys()->contains(fn ($key) => $errors->has('page_copy.'.$key)) || collect($errors->getMessages())->keys()->contains(fn ($key) => str_starts_with($key, 'page_copy_uploads.'))) open @endif>
                    <summary class="fw-bold">{{ ucfirst($group) }}</summary>
                    @foreach ($fields as $key => $default)
                        <label class="d-block mt-3">{{ Str::headline($key) }}
                            @if (in_array($key, \App\Models\StudioSetting::PAGE_COPY_IMAGE_FIELDS, true))
                                @php
                                    $currentImage = old('page_copy.'.$key, $studio->page_copy[$key] ?? '');
                                @endphp
                                @if (filled($currentImage))
                                    <img class="d-block img-thumbnail mb-2" src="{{ url($currentImage) }}" alt="" style="max-height: 8rem; max-width: 100%">
                                @endif
                                <input type="hidden" name="page_copy[{{ $key }}]" value="{{ $currentImage }}">
                                <input class="form-control" type="file" name="page_copy_uploads[{{ $key }}]" accept=".jpg,.jpeg,.png,.webp">
                                @include('admin.partials.field-error', ['name' => "page_copy_uploads.$key"])
                            @else
                                <textarea class="form-control" rows="2" maxlength="1500" name="page_copy[{{ $key }}]">{{ old('page_copy.'.$key, $studio->page_copy[$key] ?? '') }}</textarea>
                            @endif
                        </label>
                        @include('admin.partials.field-error', ['name' => 'page_copy.'.$key])
                    @endforeach
                </details>
            @endforeach
            <h3 class="h5 mt-6">Storefront lists</h3>
            <p>Use site paths or full URLs for links. Image and poster fields accept uploads. Existing <code>@studio-film</code> images continue to use the studio film poster.</p>
            @if (auth()->user()->hasPermission('Agency\StudioStudyController@index'))
                <p class="text-muted">Studio studies admin was removed in Phase 0. Product imagery is managed on each product.</p>
            @endif
            <input type="hidden" name="page_sections_present" value="1">
            @foreach (\App\Models\StudioSetting::SECTION_FIELDS as $section => $fields)
                @php
                    $rows = old('page_sections.'.$section, old('page_sections_present') ? [] : ($studio->page_sections[$section] ?? []));
                    $sectionPath = 'page_sections.'.$section;
                    $sectionUploadPrefix = 'page_section_uploads.'.$section.'.';
                @endphp
                <details class="border rounded p-3 mb-3" data-content-list @if ($errors->has($sectionPath) || $errors->has($sectionPath.'.*') || collect($errors->getMessages())->keys()->contains(fn ($key) => str_starts_with($key, $sectionUploadPrefix))) open @endif>
                    <summary class="fw-bold">{{ Str::headline($section) }}</summary>
                    @include('admin.partials.field-error', ['name' => $sectionPath])
                    <div data-content-rows>
                        @foreach ($rows as $index => $row)
                            @include('agency.admin.partials.content-row')
                        @endforeach
                    </div>
                    <template>
                        @include('agency.admin.partials.content-row', ['index' => '__ROW__', 'row' => []])
                    </template>
                    <button class="btn btn-sm btn-light-primary mt-3" type="button" data-content-add>Add item</button>
                </details>
            @endforeach
            <h3 class="h5 mt-6">Why work with Vita-Origin</h3>
            @foreach (array_pad($studio->why_items ?? [], 4, ['title' => '', 'body' => '']) as $i => $item)
                <div class="row mb-3">
                    <div class="col-md-4"><input class="form-control" name="why_title[]" value="{{ $item['title'] ?? '' }}" placeholder="Title"></div>
                    <div class="col-md-8"><input class="form-control" name="why_body[]" value="{{ $item['body'] ?? '' }}" placeholder="Text"></div>
                </div>
            @endforeach
            <h3 class="h5">Process</h3>
            @foreach (array_pad($studio->process_steps ?? [], 4, ['title' => '', 'body' => '']) as $item)
                <div class="row mb-3">
                    <div class="col-md-4"><input class="form-control" name="process_title[]" value="{{ $item['title'] ?? '' }}" placeholder="Step"></div>
                    <div class="col-md-5"><input class="form-control" name="process_body[]" value="{{ old('process_body.'.$i, $item['body'] ?? '') }}" placeholder="Text"></div>
                    <div class="col-md-3"><input class="form-control" name="process_timeframe[]" value="{{ old('process_timeframe.'.$i, $item['timeframe'] ?? '') }}" placeholder="Timeframe"></div>
                </div>
            @endforeach
            <div class="d-flex flex-wrap gap-4 mb-4">
                <input type="hidden" name="visibility_present" value="1">
                @foreach (['show_services' => 'Services', 'show_projects' => 'Projects', 'show_skills' => 'Skills', 'show_founder' => 'Founder', 'show_insights' => 'Insights', 'show_products' => 'Products', 'show_testimonials' => 'Testimonials'] as $name => $label)
                    <label class="form-check"><input class="form-check-input" type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $studio->$name))> {{ $label }}</label>
                @endforeach
            </div>
            <button class="btn btn-primary">Save storefront content</button>
        </form>
    </div></div></div></div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-content-list]').forEach((list) => {
        const rows = list.querySelector('[data-content-rows]');
        const template = list.querySelector('template');
        let nextIndex = Math.max(-1, ...Array.from(rows.children, (row) => Number(row.dataset.contentRow))) + 1;

        list.addEventListener('click', (event) => {
            if (event.target.closest('[data-content-add]')) {
                if (rows.children.length >= 30) return;
                const item = template.content.cloneNode(true);
                const row = item.firstElementChild;
                row.dataset.contentRow = nextIndex;
                row.querySelectorAll('[name]').forEach((field) => {
                    field.name = field.name.replace('__ROW__', nextIndex);
                });
                nextIndex++;
                rows.append(item);
                row.querySelector('input, select')?.focus();
            }

            if (event.target.closest('[data-content-remove]')) {
                event.target.closest('[data-content-row]').remove();
                list.querySelector('[data-content-add]').focus();
            }

            const move = event.target.closest('[data-content-move]');
            if (move) {
                const row = move.closest('[data-content-row]');
                if (move.dataset.contentMove === 'up' && row.previousElementSibling) {
                    row.previousElementSibling.before(row);
                } else if (move.dataset.contentMove === 'down' && row.nextElementSibling) {
                    row.nextElementSibling.after(row);
                }
                move.focus();
            }
        });
    });
</script>
@endpush
