@props([
    'href',
    'icon',
    'active' => false,
    'external' => false,
])

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    @class([
        'group flex min-h-10 shrink-0 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-400',
        'bg-amber-400/10 text-amber-200' => $active,
        'text-gray-300 hover:bg-white/5 hover:text-white' => ! $active,
    ])
>
    <x-front::account-icon :name="$icon" @class([
        'size-[1.125rem]',
        'text-amber-300' => $active,
        'text-gray-500 group-hover:text-gray-300' => ! $active,
    ]) />
    <span class="flex min-w-0 grow items-center justify-between gap-2 whitespace-nowrap">{{ $slot }}</span>
    @if ($external)
        <x-front::account-icon name="external-link" class="size-3.5 text-gray-500" />
        <span class="sr-only">(external site)</span>
    @endif
</a>
