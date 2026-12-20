@props(['category'])
<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
    @switch($category)
        @case('backend-apis')
        @case('rescue')
            @foreach ([0, 6, 12, 18] as $y)
                <path transform="translate(0 {{ $y }})" d="M3 18h10l8-10h7l6 8h11" />
            @endforeach
            @break
        @case('applied-ai')
        @case('ai-agents')
            @foreach ([0, 30, 60, 90, 120, 150] as $angle)
                <ellipse cx="24" cy="24" rx="8" ry="20" transform="rotate({{ $angle }} 24 24)" />
            @endforeach
            @break
        @case('full-stack-web')
        @case('media')
            @foreach ([0, 6, 12, 18] as $y)
                <path transform="translate(0 {{ $y }})" d="m4 14 20-10 20 10-20 10z" />
            @endforeach
            @break
        @case('product-engineering')
        @case('software')
            @foreach ([0, 6, 12, 18] as $x)
                <path transform="translate({{ $x }} 0)" d="m4 36 4-21 9-9 8 7-4 20-9 9z" />
            @endforeach
            @break
        @default
            <path d="m4 14 20-10 20 10v20l-20 10L4 34zm0 0 20 10 20-10M24 24v20m-14-27v14l9 5V22m10-1v15l9-5V17M11 11l20 10m-13-14 19 10" />
    @endswitch
</svg>
