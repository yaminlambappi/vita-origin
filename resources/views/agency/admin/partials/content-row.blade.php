<div class="border rounded p-3 mt-3" data-content-row="{{ $index }}">
    <div class="row g-3">
        @foreach ($fields as $field)
            @php
                $name = "page_sections[$section][$index][$field]";
                $imageField = in_array($field, \App\Models\StudioSetting::SECTION_IMAGE_FIELDS[$section] ?? [], true);
            @endphp
            <label class="col-md-6">
                {{ Str::headline($field) }}
                @if ($imageField)
                    @php
                        $currentImage = $row[$field] ?? '';
                        $previewImage = $currentImage === '@studio-film'
                            ? ($studio->page_copy['studio_film_poster'] ?? '')
                            : $currentImage;
                    @endphp
                    @if (filled($previewImage))
                        <img class="d-block img-thumbnail mb-2" src="{{ url($previewImage) }}" alt="" style="max-height: 8rem; max-width: 100%">
                    @endif
                    <input type="hidden" name="{{ $name }}" value="{{ $currentImage }}">
                    <input class="form-control" type="file" name="page_section_uploads[{{ $section }}][{{ $index }}][{{ $field }}]" accept=".jpg,.jpeg,.png,.webp">
                    @include('admin.partials.field-error', ['name' => "page_section_uploads.$section.$index.$field"])
                @elseif ($field === 'orientation')
                    <select class="form-select" name="{{ $name }}">
                        @foreach (['landscape' => 'Landscape', 'portrait' => 'Portrait'] as $value => $label)
                            <option value="{{ $value }}" @selected(($row[$field] ?? null) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @else
                    <input class="form-control" name="{{ $name }}" value="{{ $row[$field] ?? '' }}" maxlength="1500">
                @endif
                @include('admin.partials.field-error', ['name' => "page_sections.$section.$index.$field"])
            </label>
        @endforeach
    </div>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <button class="btn btn-sm btn-light" type="button" data-content-move="up">Move up</button>
        <button class="btn btn-sm btn-light" type="button" data-content-move="down">Move down</button>
        <button class="btn btn-sm btn-light-danger" type="button" data-content-remove>Remove item</button>
    </div>
</div>
