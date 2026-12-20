@php($formId = 'delete-' . md5($action))
<form method="POST" action="{{ $action }}" id="{{ $formId }}" class="d-inline">
    @csrf
    @method('DELETE')
    <button type="button" class="btn {{ $class ?? 'btn-light-danger btn-icon btn-sm' }}" title="{{ $label ?? 'Delete' }}"
        onclick="if (confirm(@js($confirm ?? 'Are you sure you want to delete this?'))) document.getElementById('{{ $formId }}').submit();">
        @if (isset($text))
            {{ $text }}
        @else
            <i class="fa-solid fa-trash-can"></i>
        @endif
    </button>
</form>
