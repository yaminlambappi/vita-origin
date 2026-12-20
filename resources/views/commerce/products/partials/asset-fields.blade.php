@php($uid = $asset->id ?? 'new')
<div class="row">
    <div class="col-md-5 mb-4">
        <label class="form-label required" for="asset_title_{{ $uid }}">Title</label>
        <input type="text" name="title" id="asset_title_{{ $uid }}" class="form-control" value="{{ $asset->title }}" maxlength="150" required placeholder="e.g. Source files">
    </div>
    <div class="col-md-3 mb-4">
        <label class="form-label required" for="asset_type_{{ $uid }}">Type</label>
        <select name="type" id="asset_type_{{ $uid }}" class="form-select">
            @foreach (\App\Models\ProductAsset::TYPES as $value => $label)
                <option value="{{ $value }}" @selected($asset->type === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 mb-4">
        <label class="form-label" for="asset_version_{{ $uid }}">Version</label>
        <select name="product_version_id" id="asset_version_{{ $uid }}" class="form-select">
            <option value="">—</option>
            @foreach ($product->versions as $version)
                <option value="{{ $version->id }}" @selected($asset->product_version_id === $version->id)>v{{ $version->version }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2 mb-4 d-flex align-items-end">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="asset_active_{{ $uid }}" @checked($asset->is_active)>
            <label class="form-check-label" for="asset_active_{{ $uid }}">Available</label>
        </div>
    </div>
</div>
