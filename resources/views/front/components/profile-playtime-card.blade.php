@props([
    'playTimeSeconds' => 0,
])

@php
    /**
     * Playtime tiers, ordered from lowest to highest. A tier's level is its position in this list.
     *
     * @var array<int, array{key: string, name: string, icon: string, minimumHours: int}> $tiers
     */
    $tiers = [
        ['key' => 'newcomer', 'name' => 'Newcomer', 'icon' => 'seedling', 'minimumHours' => 0],
        ['key' => 'settler', 'name' => 'Settler', 'icon' => 'home', 'minimumHours' => 10],
        ['key' => 'regular', 'name' => 'Regular', 'icon' => 'bolt', 'minimumHours' => 50],
        ['key' => 'adventurer', 'name' => 'Adventurer', 'icon' => 'compass', 'minimumHours' => 100],
        ['key' => 'veteran', 'name' => 'Veteran', 'icon' => 'award', 'minimumHours' => 200],
        ['key' => 'champion', 'name' => 'Champion', 'icon' => 'trophy', 'minimumHours' => 350],
        ['key' => 'elder', 'name' => 'Elder', 'icon' => 'crown', 'minimumHours' => 500],
        ['key' => 'legend', 'name' => 'Legend', 'icon' => 'diamond', 'minimumHours' => 1000],
        ['key' => 'mythic', 'name' => 'Mythic', 'icon' => 'flame', 'minimumHours' => 2000],
        ['key' => 'celestial', 'name' => 'Celestial', 'icon' => 'planet', 'minimumHours' => 3500],
    ];

    $playTimeSeconds = max(0, (int) $playTimeSeconds);
    $playTimeHours = intdiv($playTimeSeconds, 3600);

    $tierLevel = (int) collect($tiers)->filter(fn (array $tier): bool => $playTimeHours >= $tier['minimumHours'])->keys()->last();
    $currentTier = $tiers[$tierLevel];
    $nextTier = $tiers[$tierLevel + 1] ?? null;

    $progressPercent = 100;
    $hoursUntilNextTier = null;
    if ($nextTier) {
        $tierSpanSeconds = ($nextTier['minimumHours'] - $currentTier['minimumHours']) * 3600;
        $progressPercent = (int) floor((($playTimeSeconds - $currentTier['minimumHours'] * 3600) / $tierSpanSeconds) * 100);
        $hoursUntilNextTier = (int) ceil(($nextTier['minimumHours'] * 3600 - $playTimeSeconds) / 3600);
    }

    /** Effects are cumulative: each tier keeps everything from the tiers below it. */
    $effects = array_keys(array_filter([
        'aura' => $tierLevel >= 1,
        'breathe' => $tierLevel >= 1 && $tierLevel <= 3,
        'sweep' => $tierLevel >= 2,
        'stripes' => $tierLevel >= 3,
        'motes' => $tierLevel >= 3,
        'ring' => $tierLevel >= 4,
        'gradient-text' => $tierLevel >= 4,
        'orbit' => $tierLevel >= 4 && $tierLevel <= 5,
        'rays' => $tierLevel >= 6,
        'star-shapes' => $tierLevel >= 6,
        'embers' => $tierLevel >= 6,
        'pulse' => $tierLevel >= 6,
        'lift' => $tierLevel >= 6,
        'flowing-text' => $tierLevel >= 6,
        'float' => $tierLevel >= 7,
        'thick-ring' => $tierLevel >= 7,
        'flames' => $tierLevel >= 8,
        'nebula' => $tierLevel >= 9,
        'shooting-stars' => $tierLevel >= 9,
        'planets' => $tierLevel >= 9,
    ]));

    $moteCount = $tierLevel >= 3 ? ($tierLevel * 2) + (max(0, $tierLevel - 6) * 2) : 0;
    $emberCount = $tierLevel >= 6 ? ($tierLevel * 4) - 17 : 0;
    $flameCount = $tierLevel >= 8 ? 7 : 0;
    $shootingStarCount = $tierLevel >= 9 ? 3 : 0;
@endphp

<section
    aria-labelledby="playtime-heading"
    {{ $attributes->class(['profile-playtime rounded-2xl p-5 shadow-xl shadow-black/20 backdrop-blur-lg sm:p-6']) }}
    data-tier="{{ $currentTier['key'] }}"
    data-tier-level="{{ $tierLevel }}"
    data-fx="{{ implode(' ', $effects) }}"
>
    @if (in_array('nebula', $effects, true))
        <div class="profile-playtime__nebula" aria-hidden="true"></div>
    @endif

    <div class="profile-playtime__aura" aria-hidden="true"></div>

    @if ($flameCount > 0)
        <div class="profile-playtime__flames" aria-hidden="true">
            @for ($flame = 0; $flame < $flameCount; $flame++)
                <span style="--flame-x: {{ -6 + $flame * 16 }}%; --flame-height: {{ 45 + (($flame * 29) % 35) }}%; --flame-delay: {{ round($flame * 0.23, 2) }}s; --flame-duration: {{ 1.4 + ($flame % 3) * 0.35 }}s"></span>
            @endfor
        </div>
    @endif

    @if ($moteCount > 0)
        <div class="profile-playtime__stars" aria-hidden="true">
            @for ($star = 0; $star < $moteCount; $star++)
                <span style="--star-x: {{ 3 + (($star * 53 + 11) % 94) }}%; --star-y: {{ 4 + (($star * 37 + 7) % 90) }}%; --star-size: {{ (in_array('star-shapes', $effects, true) ? 6 : 2) + ($star % 3) }}px; --star-delay: {{ round($star * 0.37, 2) }}s; --star-duration: {{ 2.5 + ($star % 4) * 0.6 }}s"></span>
            @endfor
        </div>
    @endif

    @if ($shootingStarCount > 0)
        <div class="profile-playtime__shooting-stars" aria-hidden="true">
            @for ($shootingStar = 0; $shootingStar < $shootingStarCount; $shootingStar++)
                <span style="--shoot-x: {{ 55 + $shootingStar * 18 }}%; --shoot-y: {{ -5 + $shootingStar * 12 }}%; --shoot-delay: {{ $shootingStar * 2.7 }}s"></span>
            @endfor
        </div>
    @endif

    @if ($emberCount > 0)
        <div class="profile-playtime__sparkles" aria-hidden="true">
            @for ($sparkle = 0; $sparkle < $emberCount; $sparkle++)
                <span style="--sparkle-x: {{ 4 + (($sparkle * 37) % 92) }}%; --sparkle-delay: {{ round($sparkle * 0.41, 2) }}s; --sparkle-duration: {{ 3.2 + ($sparkle % 3) * 0.6 }}s"></span>
            @endfor
        </div>
    @endif

    <div class="relative flex items-start justify-between gap-4">
        <div>
            <p class="profile-playtime__eyebrow text-xs font-semibold uppercase tracking-[0.18em]">Player milestone</p>
            <h2 id="playtime-heading" class="mt-1 text-lg font-bold text-white">Total playtime</h2>
        </div>
        <span class="profile-playtime__emblem-wrap" title="{{ $currentTier['name'] }} tier">
            <span class="profile-playtime__halo" aria-hidden="true"></span>
            @if (in_array('planets', $effects, true))
                <span class="profile-playtime__orbit profile-playtime__orbit--inner" aria-hidden="true"></span>
                <span class="profile-playtime__orbit profile-playtime__orbit--outer" aria-hidden="true"></span>
            @endif
            <span class="profile-playtime__emblem">
                <x-front::account-icon :name="$currentTier['icon']" class="size-6" />
            </span>
        </span>
    </div>

    <div class="relative mt-5 flex items-end gap-3">
        <span class="profile-playtime__hours text-5xl font-black leading-none tracking-tight tabular-nums">{{ number_format($playTimeHours) }}</span>
        <span class="pb-1 text-sm font-semibold text-gray-300">{{ Str::plural('hour', $playTimeHours) }}<br>played</span>
    </div>

    <div class="relative mt-6">
        <div class="flex items-baseline justify-between gap-3">
            <p class="profile-playtime__tier-name text-sm font-black uppercase tracking-[0.2em]">{{ $currentTier['name'] }}</p>
            <p class="text-xs text-gray-400">
                @if ($nextTier)
                    {{ number_format($hoursUntilNextTier) }} {{ Str::plural('hr', $hoursUntilNextTier) }} to {{ $nextTier['name'] }}
                @else
                    Highest tier reached
                @endif
            </p>
        </div>
        <div
            class="profile-playtime__track mt-2"
            role="progressbar"
            aria-label="Progress to {{ $nextTier['name'] ?? 'max' }} tier"
            aria-valuemin="0"
            aria-valuemax="100"
            aria-valuenow="{{ $progressPercent }}"
        >
            <div class="profile-playtime__fill" style="width: {{ max($progressPercent, 3) }}%"></div>
        </div>
        <p class="mt-2 text-[11px] text-gray-500">Tier {{ $tierLevel + 1 }} of {{ count($tiers) }}</p>
    </div>
</section>
