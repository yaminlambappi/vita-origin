@props(['name'])
<svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    @switch($name)
        @case('water')<path d="M12 2C11 5 5 11 5 15a7 7 0 0 0 14 0c0-4-6-10-7-13Z"/><path d="M9 15q0 2 2 3"/>@break
        @case('electrolyte')<path d="M14 2 4 14h7l-1 8 10-12h-7Z"/>@break
        @case('juice')<circle cx="12" cy="14" r="8"/><path d="M12 6q1-5 7-4-1 4-7 4Zm0 0L9 3m-1 9-1 2"/>@break
        @case('waves')<path d="M1 7q3-3 11 0t11 0M1 12q3-3 11 0t11 0M1 17q3-3 11 0t11 0"/>@break
        @case('out')<path d="M5 19 19 5M6 5h13v13"/>@break
        @case('pause')<path stroke-width="3" d="M9 5v14m6-14v14"/>@break
        @case('play')<path d="M6 4v16l13-8Z" fill="currentColor"/>@break
        @case('menu')<path d="M3 8h18M3 16h18"/>@break
        @case('scroll')<rect x="5" y="1" width="14" height="22" rx="7"/><path d="M12 6v4"/>@break
        @case('prev')<path d="M21 12H3m7-7-7 7 7 7"/>@break
        @default<path d="M3 12h18m-7-7 7 7-7 7"/>
    @endswitch
</svg>
