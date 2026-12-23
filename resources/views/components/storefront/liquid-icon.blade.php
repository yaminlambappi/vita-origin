@props(['name'])
<svg {{ $attributes }} aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
    @switch($name)
        @case('water')<path d="M12 2C11 5 5 11 5 15a7 7 0 0 0 14 0c0-4-6-10-7-13Z"/><path d="M9 15q0 2 2 3"/>@break
        @case('electrolyte')<path d="M14 2 4 14h7l-1 8 10-12h-7Z"/>@break
        @case('juice')<circle cx="12" cy="14" r="8"/><path d="M12 6q1-5 7-4-1 4-7 4Zm0 0L9 3m-1 9-1 2"/>@break
        @case('waves')<path d="M1 7q3-3 11 0t11 0M1 12q3-3 11 0t11 0M1 17q3-3 11 0t11 0"/>@break
        @case('droplet')<path d="M12 2.5c-1.5 3.5-6.5 8.5-6.5 13a6.5 6.5 0 0 0 13 0c0-4.5-5-9.5-6.5-13Z"/>@break
        @case('shield')<path d="M12 2 4 5.5v6c0 5.2 3.4 9.6 8 10.5 4.6-.9 8-5.3 8-10.5v-6L12 2Z"/><path d="m9 12 2 2 4-4"/>@break
        @case('flask')<path d="M9 3h6M10 3v5.4L4.8 17.2A2 2 0 0 0 6.5 20h11a2 2 0 0 0 1.7-2.8L14 8.4V3"/><path d="M7 15h10"/>@break
        @case('truck')<rect x="1" y="4" width="14" height="12" rx="2"/><path d="M15 8h4l4 4v4h-8V8Z"/><circle cx="5.5" cy="18" r="2"/><circle cx="18.5" cy="18" r="2"/>@break
        @case('globe')<circle cx="12" cy="12" r="9"/><path d="M3.6 9h16.8M3.6 15h16.8M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>@break
        @case('check')<path d="M20 6 9 17l-5-5"/>@break
        @case('spark')<path d="m12 2 2.4 7.2L22 12l-7.6 2.8L12 22l-2.4-7.2L2 12l7.6-2.8L12 2Z"/>@break
        @case('out')<path d="M5 19 19 5M6 5h13v13"/>@break
        @case('pause')<path stroke-width="3" d="M9 5v14m6-14v14"/>@break
        @case('play')<path d="M6 4v16l13-8Z" fill="currentColor"/>@break
        @case('menu')<path d="M3 8h18M3 16h18"/>@break
        @case('scroll')<rect x="5" y="1" width="14" height="22" rx="7"/><path d="M12 6v4"/>@break
        @case('prev')<path d="M21 12H3m7-7-7 7 7 7"/>@break
        @default<path d="M3 12h18m-7-7 7 7-7 7"/>
    @endswitch
</svg>
