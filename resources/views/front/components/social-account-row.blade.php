@props([
    'player',
    'caption',
])

<li class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-white/10 bg-white/[0.03] p-4">
    <div class="flex min-w-0 items-center gap-3">
        @if (! empty($player->uuids))
            <img src="https://minotar.net/helm/{{ $player->uuids[0] }}/40" class="size-10 shrink-0 rounded-lg border border-white/10 bg-gray-800" alt="" loading="lazy">
        @else
            <span class="size-10 shrink-0 rounded-lg border border-white/10 bg-gray-800" aria-hidden="true"></span>
        @endif
        <div class="min-w-0">
            <p class="truncate font-semibold text-white">{{ $player->name }}</p>
            <p class="text-xs text-gray-400">
                {{ $caption }}
                <time datetime="{{ $player->since->toIso8601String() }}" title="{{ $player->since->toDayDateTimeString() }}">{{ $player->since->diffForHumans() }}</time>
            </p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        {{ $slot }}
    </div>
</li>
