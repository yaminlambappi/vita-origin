@php($uid = $version->id ?? 'new')
<div class="row">
    <div class="col-md-4 mb-4">
        <label class="form-label required" for="version_{{ $uid }}">Version</label>
        <input type="text" name="version" id="version_{{ $uid }}" class="form-control" value="{{ $version->version }}" placeholder="1.2.0" maxlength="30" required>
    </div>
    <div class="col-md-4 mb-4">
        <label class="form-label" for="released_at_{{ $uid }}">Release date</label>
        <input type="date" name="released_at" id="released_at_{{ $uid }}" class="form-control" value="{{ $version->released_at?->format('Y-m-d') }}">
    </div>
    <div class="col-md-4 mb-4 d-flex align-items-end">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="make_current" value="1" id="make_current_{{ $uid }}" @checked(! $version->exists)>
            <label class="form-check-label" for="make_current_{{ $uid }}">Set as current version</label>
        </div>
    </div>
    <div class="col-12 mb-4">
        <label class="form-label" for="release_notes_{{ $uid }}">Release notes</label>
        <textarea name="release_notes" id="release_notes_{{ $uid }}" rows="5" class="form-control">{{ $version->release_notes }}</textarea>
        @include('admin.partials.markdown-help')
    </div>
</div>
