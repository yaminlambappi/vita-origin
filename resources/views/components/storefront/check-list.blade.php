@props(['items', 'columns' => 1])
<ul {{ $attributes->class(['grid gap-3', 'sm:grid-cols-2' => $columns > 1]) }}>
    @foreach ($items as $item)
        <li class="flex gap-3 rounded-2xl bg-white p-4 text-[15px] leading-6 text-ink-soft ring-1 ring-line">
            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-700">
                <x-storefront.icon name="check" class="h-3 w-3" stroke="2.5" />
            </span>
            <span>{{ $item }}</span>
        </li>
    @endforeach
</ul>
