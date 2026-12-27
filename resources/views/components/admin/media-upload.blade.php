@props([
    'name' => 'image',
    'label' => 'Image',
    'currentUrl' => null,
    'altName' => null,
    'altValue' => '',
    'removeName' => null,
    'dimensions' => '1200 × 800 px (3:2 or 16:9 recommended)',
    'accept' => 'image/jpeg,image/png,image/webp,image/svg+xml',
    'isVideo' => false,
    'help' => 'Select or drag a file to preview immediately before saving. Existing media is preserved until you save.',
])

@php
    $inputId = 'media_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $name) . '_' . substr(md5($name . $label), 0, 6);
@endphp

<div class="erp-media-uploader border rounded p-3 mb-3" data-instant-media-widget data-existing-url="{{ $currentUrl }}">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
        <label class="form-label fw-semibold mb-0" for="{{ $inputId }}">{{ $label }}</label>
        <span class="badge badge-light-info fs-8">Recommended: {{ $dimensions }}</span>
    </div>

    <div class="row g-3 align-items-center">
        <div class="col-md-4">
            <div class="erp-media-preview-box rounded d-flex align-items-center justify-content-center overflow-hidden position-relative"
                 style="min-height: 130px; max-height: 170px; background: #071626; border: 1px dashed #2e5575;"
                 data-media-dropzone>
                @if ($currentUrl)
                    @if ($isVideo)
                        <video src="{{ $currentUrl }}" controls muted playsinline class="w-100 h-100" style="max-height:160px;object-fit:contain" data-media-existing-preview></video>
                    @else
                        <img src="{{ $currentUrl }}" alt="{{ $altValue ?: $label }}" class="img-fluid" style="max-height:160px;object-fit:contain" data-media-existing-preview>
                    @endif
                @else
                    <div class="text-center text-muted p-3" data-media-empty-state>
                        <i class="fa-solid fa-cloud-arrow-up fs-2 d-block mb-1 text-primary"></i>
                        <span class="fs-8">No media uploaded</span>
                    </div>
                @endif
                <img src="" alt="Staged preview" class="img-fluid d-none" style="max-height:160px;object-fit:contain" data-media-staged-img>
                <video src="" controls muted playsinline class="w-100 h-100 d-none" style="max-height:160px;object-fit:contain" data-media-staged-video></video>
            </div>
        </div>

        <div class="col-md-8">
            <input type="file"
                   class="form-control form-control-sm mb-2"
                   id="{{ $inputId }}"
                   name="{{ $name }}"
                   accept="{{ $accept }}"
                   data-instant-media-input>

            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge badge-light-warning d-none" data-media-staged-badge>Unsaved preview</span>
                <span class="text-muted fs-8 text-break" data-media-file-meta>
                    @if ($currentUrl)
                        Current asset active · Choose a file to preview replacement
                    @else
                        {{ $help }}
                    @endif
                </span>
                <button type="button" class="btn btn-xs btn-light-warning py-1 px-2 fs-8 d-none" data-media-cancel-replace>
                    <i class="fa-solid fa-rotate-left me-1"></i> Cancel replacement
                </button>
            </div>

            @if ($altName)
                <div class="mt-2">
                    <label class="form-label fs-8 text-muted mb-1" for="{{ $inputId }}_alt">Alt text (Accessibility &amp; SEO)</label>
                    <input type="text"
                           class="form-control form-control-sm"
                           id="{{ $inputId }}_alt"
                           name="{{ $altName }}"
                           value="{{ old($altName, $altValue) }}"
                           maxlength="255"
                           placeholder="Describe the image">
                    @error($altName)
                        <div class="text-danger fs-8 mt-1">{{ $message }}</div>
                    @enderror
                </div>
            @endif

            @if ($removeName && $currentUrl)
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="{{ $removeName }}" value="1" id="{{ $inputId }}_remove" data-media-remove-toggle>
                    <label class="form-check-label fs-8 text-warning" for="{{ $inputId }}_remove">Remove current media when saving</label>
                </div>
            @endif

            @error($name)
                <div class="text-danger fs-8 mt-1">{{ $message }}</div>
            @enderror
        </div>
    </div>
</div>
