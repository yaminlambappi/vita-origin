@props(['items', 'title' => 'Catalog', 'fallbackUrl' => null, 'fallbackLabel' => 'Default category bottle artwork'])

<fieldset class="border rounded p-4 my-5" data-catalog-media-manager>
    <legend class="fs-6">Images and videos</legend>
    <label class="form-label" for="catalog-media-files">Upload images and videos</label>
    <input class="form-control" id="catalog-media-files" type="file" name="media_files[]" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" multiple aria-describedby="catalog-media-help" data-media-file-input>
    <div class="form-text" id="catalog-media-help">Choose multiple JPG, PNG, WebP, GIF, MP4, or WebM files. Selected files preview immediately below and are saved when you submit the form.</div>
    @error('media_files')<div class="text-danger mt-2">{{ $message }}</div>@enderror
    @foreach ($errors->get('media_files.*') as $messages)
        @foreach ($messages as $message)<div class="text-danger mt-2">{{ $message }}</div>@endforeach
    @endforeach

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4 mt-2 d-none" data-media-staged-grid></div>

    @if ($items)
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4 mt-1">
            @foreach ($items as $item)
                <div class="col">
                    <div class="border rounded p-3 h-100 d-flex flex-column" style="background:rgba(11,30,50,.55)">
                        <div class="rounded mb-3 d-flex align-items-center justify-content-center overflow-hidden" style="aspect-ratio:16/9;background:#08192b;border:1px solid #25435c">
                            <x-storefront.catalog-media :item="$item" :label="$title.' media '.$loop->iteration" class="d-block w-100 h-100" style="object-fit:contain;max-height:220px" />
                        </div>
                        <label class="form-label" for="description-{{ $item['id'] }}">Media description</label>
                        <input class="form-control form-control-sm mb-3" id="description-{{ $item['id'] }}" name="media_descriptions[{{ $item['id'] }}]" maxlength="250" value="{{ old('media_descriptions.'.$item['id'], $item['description']) }}">
                        <div class="d-flex flex-wrap gap-3 mt-auto">
                            <label class="form-check">
                                <input class="form-check-input" type="radio" name="cover_media" value="{{ $item['id'] }}" @checked(old('cover_media', $items[0]['id']) === $item['id'])>
                                Cover
                            </label>
                            <label class="form-check">
                                <input class="form-check-input" type="checkbox" name="remove_media_files[]" value="{{ $item['id'] }}" @checked(in_array($item['id'], (array) old('remove_media_files'), true))>
                                Remove on save
                            </label>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @elseif ($fallbackUrl)
        <div class="mt-3 p-3 rounded border d-flex align-items-center gap-4" style="background:rgba(11,30,50,.45)">
            <div class="rounded d-flex align-items-center justify-content-center p-2" style="width:88px;height:88px;background:#08192b;border:1px solid #25435c;flex-shrink:0">
                <img src="{{ $fallbackUrl }}" alt="{{ $fallbackLabel }}" style="max-width:100%;max-height:100%;object-fit:contain">
            </div>
            <div>
                <div class="fw-bold text-gray-800">{{ $fallbackLabel }}</div>
                <div class="text-muted fs-7">No custom product media uploaded yet. The storefront displays the category studio render until you upload product photos or videos above.</div>
            </div>
        </div>
    @endif
</fieldset>

@once
    @push('scripts')
        <script>
            document.querySelectorAll('[data-catalog-media-manager]').forEach((m) => {
                const input = m.querySelector('[data-media-file-input]'), grid = m.querySelector('[data-media-staged-grid]');
                if (!input || !grid) return;
                input.addEventListener('change', () => {
                    grid.innerHTML = '';
                    const files = Array.from(input.files || []);
                    grid.classList.toggle('d-none', !files.length);
                    files.forEach((f) => {
                        const u = URL.createObjectURL(f), col = document.createElement('div');
                        col.className = 'col';
                        const el = f.type.startsWith('video/')
                            ? `<video src="${u}" controls muted playsinline style="width:100%;height:100%;object-fit:contain;max-height:190px"></video>`
                            : `<img src="${u}" alt="" style="width:100%;height:100%;object-fit:contain;max-height:190px">`;
                        col.innerHTML = `<div class="border border-primary rounded p-3 h-100" style="background:rgba(20,61,84,.35)"><div class="d-flex justify-content-between align-items-center mb-2"><span class="badge badge-light-primary">Staged</span><span class="text-muted fs-8 text-truncate ms-2" style="max-width:150px">${f.name}</span></div><div class="rounded d-flex align-items-center justify-content-center overflow-hidden" style="aspect-ratio:16/9;background:#08192b">${el}</div></div>`;
                        grid.appendChild(col);
                    });
                });
            });
        </script>
    @endpush
@endonce
