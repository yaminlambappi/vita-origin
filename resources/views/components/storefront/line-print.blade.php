@props(['mode' => 'contour', 'seed' => '', 'dark' => false])
<div {{ $attributes->class(['line-print', 'engraving', 'print-dark' => $dark]) }} data-line-print aria-hidden="true">
    <svg viewBox="0 0 500 240" focusable="false" preserveAspectRatio="xMidYMid meet">
        <path class="engraving-guides" d="M28 120h30m384 0h30M250 13v10m0 194v10M24 27v-6h6m440 0h6v6M24 213v6h6m440 0h6v-6"/>
        @foreach (array_chunk(\App\Support\StudioPrint::paths($mode, (string) $seed), 9) as $band)
            <g class="engraving-cuts" style="--band: {{ $loop->index - 2 }}; --layer: {{ $loop->index }}">
                @foreach ($band as $path)<path fill-rule="evenodd" d="{{ $path }}"/>@endforeach
            </g>
        @endforeach
    </svg>
</div>
