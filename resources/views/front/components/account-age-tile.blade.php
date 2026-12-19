@props([
    'createdAt' => null,
])

@php
    /**
     * Account age tiers, ordered from oldest to newest.
     *
     * @var array<int, array{key: string, name: string, icon: string, minimumDays: int}> $tiers
     */
    $tiers = [
        ['key' => 'legend', 'name' => 'Legend', 'icon' => 'diamond', 'minimumDays' => 1825],
        ['key' => 'elder', 'name' => 'Elder', 'icon' => 'crown', 'minimumDays' => 1095],
        ['key' => 'veteran', 'name' => 'Veteran', 'icon' => 'award', 'minimumDays' => 365],
        ['key' => 'regular', 'name' => 'Regular', 'icon' => 'flame', 'minimumDays' => 180],
        ['key' => 'settler', 'name' => 'Settler', 'icon' => 'home', 'minimumDays' => 30],
        ['key' => 'newcomer', 'name' => 'Newcomer', 'icon' => 'seedling', 'minimumDays' => 0],
    ];

    $daysOnServer = $createdAt ? max(0, (int) $createdAt->diffInDays()) : null;
    $currentTierIndex = $daysOnServer === null
        ? null
        : collect($tiers)->search(fn (array $tier): bool => $daysOnServer >= $tier['minimumDays']);
    $currentTier = $currentTierIndex === null ? null : $tiers[$currentTierIndex];
    $nextTier = $currentTierIndex ? $tiers[$currentTierIndex - 1] : null;

    $progressPercent = 100;
    $daysUntilNextTier = null;
    if ($currentTier && $nextTier) {
        $tierSpan = $nextTier['minimumDays'] - $currentTier['minimumDays'];
        $progressPercent = (int) floor((($daysOnServer - $currentTier['minimumDays']) / $tierSpan) * 100);
        $daysUntilNextTier = $nextTier['minimumDays'] - $daysOnServer;
    }

    $sparkleCount = match ($currentTier['key'] ?? null) {
        'legend' => 8,
        'elder' => 5,
        default => 0,
    };
@endphp

<div
    {{ $attributes->class(['account-age-tile flex min-w-0 flex-col rounded-xl p-3.5 sm:p-4']) }}
    data-tier="{{ $currentTier['key'] ?? 'unknown' }}"
>
    @if ($sparkleCount > 0)
        <div class="account-age-tile__sparkles" aria-hidden="true">
            @for ($sparkle = 0; $sparkle < $sparkleCount; $sparkle++)
                <span style="--sparkle-x: {{ 8 + (($sparkle * 37) % 84) }}%; --sparkle-delay: {{ $sparkle * 0.55 }}s; --sparkle-duration: {{ 3 + ($sparkle % 3) }}s"></span>
            @endfor
        </div>
    @endif

    <div class="relative flex items-center justify-between gap-2">
        <div class="flex min-w-0 items-center gap-2 text-gray-400">
            <x-front::account-icon name="calendar" class="account-age-tile__accent size-4" />
            <p class="truncate text-xs font-semibold uppercase tracking-[0.12em]">Member since</p>
        </div>
        @if ($currentTier)
            <span class="account-age-tile__emblem" title="{{ $currentTier['name'] }} tier">
                <x-front::account-icon :name="$currentTier['icon']" class="size-4" />
            </span>
        @endif
    </div>

    <div class="relative mt-3 grow text-base font-semibold text-white">
        @if ($createdAt)
            <time datetime="{{ $createdAt->toIso8601String() }}">{{ $createdAt->format('j M Y') }}</time>
            <p class="mt-0.5 text-sm font-normal text-gray-400">{{ number_format($daysOnServer) }} {{ Str::plural('day', $daysOnServer) }} on the server</p>
        @else
            <span class="text-gray-400">Unknown</span>
        @endif
    </div>

    @if ($currentTier)
        <div class="relative mt-3">
            <p class="account-age-tile__tier-name text-xs font-bold uppercase tracking-[0.16em]">{{ $currentTier['name'] }}</p>
            <div
                class="account-age-tile__track mt-1.5"
                role="progressbar"
                aria-label="Progress to {{ $nextTier['name'] ?? 'max' }} tier"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="{{ $progressPercent }}"
            >
                <div class="account-age-tile__fill" style="width: {{ max($progressPercent, 3) }}%"></div>
            </div>
            <p class="mt-1 text-xs text-gray-400">
                @if ($nextTier)
                    {{ number_format($daysUntilNextTier) }} {{ Str::plural('day', $daysUntilNextTier) }} until {{ $nextTier['name'] }}
                @else
                    Highest tier reached
                @endif
            </p>
        </div>
    @endif
</div>
