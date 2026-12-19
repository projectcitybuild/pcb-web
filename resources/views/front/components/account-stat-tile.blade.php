@props([
    'icon',
    'label',
    'href' => null,
    'linkLabel' => null,
    'highlight' => false,
])

<div {{ $attributes->class([
    'flex min-w-0 flex-col rounded-xl border p-3.5 sm:p-4',
    'border-amber-400/25 bg-amber-400/[0.05]' => $highlight,
    'border-white/10 bg-white/[0.02]' => ! $highlight,
]) }}>
    <div class="flex items-center gap-2 text-gray-400">
        <x-front::account-icon :name="$icon" @class(['size-4', 'text-amber-300' => $highlight]) />
        <p class="text-xs font-semibold uppercase tracking-[0.12em]">{{ $label }}</p>
    </div>
    <div class="mt-3 grow text-base font-semibold text-white">{{ $slot }}</div>
    @if ($href)
        <a href="{{ $href }}" class="mt-3 inline-flex items-center gap-1 self-start text-sm font-medium text-amber-300 hover:text-amber-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-400">
            {{ $linkLabel }}
            <x-front::account-icon name="arrow-right" class="size-3.5" />
        </a>
    @endif
</div>
