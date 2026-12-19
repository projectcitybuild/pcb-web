@props([
    'player',
    'caption',
])

<li class="flex flex-col gap-3 bg-white/[0.02] p-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex min-w-0 items-center gap-3">
        @if (! empty($player->uuids))
            <img
                src="https://minotar.net/helm/{{ $player->uuids[0] }}/80"
                class="size-10 shrink-0 rounded-lg bg-gray-800 ring-1 ring-white/10"
                style="image-rendering: pixelated"
                alt=""
                loading="lazy"
            >
        @else
            <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-gray-800 text-gray-500 ring-1 ring-white/10" aria-hidden="true">
                <x-front::account-icon name="user" class="size-5" />
            </span>
        @endif
        <div class="min-w-0">
            <p class="truncate font-semibold text-white">{{ $player->name }}</p>
            <p class="text-xs text-gray-400">
                {{ $caption }}
                <time datetime="{{ $player->since->toIso8601String() }}" title="{{ $player->since->format('j M Y, g:i A') }}">{{ $player->since->diffForHumans() }}</time>
            </p>
        </div>
    </div>

    <div class="flex shrink-0 gap-2 [&>form]:grow sm:[&>form]:grow-0 [&_button]:w-full">
        {{ $slot }}
    </div>
</li>
