@props(['saveLabel' => 'Save', 'deleteForm' => null, 'deleteLabel' => 'Delete'])

<div {{ $attributes->class('d-flex flex-wrap align-items-center gap-2') }}>
    <div class="d-inline-flex align-items-center gap-2">
        <button class="btn btn-primary text-nowrap" type="submit">{{ $saveLabel }}</button>
        @if ($deleteForm)
            <button class="btn btn-light-danger text-nowrap" type="submit" form="{{ $deleteForm }}">{{ $deleteLabel }}</button>
        @endif
    </div>
    {{ $slot }}
</div>
