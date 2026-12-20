@props(['items', 'title' => 'Catalog'])

<fieldset class="border rounded p-4 my-5">
    <legend class="fs-6">Images and videos</legend>
    <label class="form-label" for="catalog-media-files">Upload images and videos</label>
    <input class="form-control" id="catalog-media-files" type="file" name="media_files[]" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" multiple aria-describedby="catalog-media-help">
    <div class="form-text" id="catalog-media-help">Choose multiple JPG, PNG, WebP, GIF, MP4, or WebM files. New files are added when you save.</div>
    @error('media_files')<div class="text-danger mt-2">{{ $message }}</div>@enderror
    @foreach ($errors->get('media_files.*') as $messages)
        @foreach ($messages as $message)<div class="text-danger mt-2">{{ $message }}</div>@endforeach
    @endforeach

    @if ($items)
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4 mt-1">
            @foreach ($items as $item)
                <div class="col">
                    <div class="border rounded p-3 h-100">
                        <x-storefront.catalog-media :item="$item" :label="$title.' media '.$loop->iteration" class="d-block w-100 rounded bg-dark object-fit-contain mb-3" style="aspect-ratio: 16 / 9" />
                        <label class="form-label" for="description-{{ $item['id'] }}">Media description</label>
                        <input class="form-control form-control-sm mb-3" id="description-{{ $item['id'] }}" name="media_descriptions[{{ $item['id'] }}]" maxlength="250" value="{{ old('media_descriptions.'.$item['id'], $item['description']) }}">
                        <div class="d-flex flex-wrap gap-3">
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
    @endif
</fieldset>
