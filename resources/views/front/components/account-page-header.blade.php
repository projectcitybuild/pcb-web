@props([
    'title',
    'description' => null,
    'eyebrow' => null,
    'headingId' => null,
    'level' => 2,
])

<div {{ $attributes->class(['mb-6 flex flex-col gap-4 border-b border-white/10 pb-6 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="mb-1 text-xs font-semibold uppercase tracking-[0.16em] text-amber-300/90">{{ $eyebrow }}</p>
        @endif
        <h{{ $level }} @if ($headingId) id="{{ $headingId }}" @endif class="text-xl font-bold text-white sm:text-2xl">{{ $title }}</h{{ $level }}>
        @if ($description)
            <p class="mt-1.5 max-w-2xl text-sm leading-6 text-gray-400">{{ $description }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex shrink-0 flex-wrap gap-2">{{ $actions }}</div>
    @endisset
</div>
