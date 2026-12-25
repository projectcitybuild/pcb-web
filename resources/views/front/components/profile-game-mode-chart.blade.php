@props([
    'breakdown' => [],
    'totalSeconds' => 0,
])

@php
    /**
     * Outline icons (Tabler, 24px grid) shown beside each game mode's axis label.
     *
     * @var array<string, list<string>> $icons
     */
    $icons = [
        'survival' => ['M20 4v5l-9 7l-4 4l-3 -3l4 -4l7 -9z', 'M6.5 11.5l6 6'],
        'creative' => ['M21 16.008v-8.018a1.98 1.98 0 0 0 -1 -1.717l-7 -4.008a2.016 2.016 0 0 0 -2 0l-7 4.008c-.619 .355 -1 1.01 -1 1.718v8.018c0 .709 .381 1.363 1 1.717l7 4.008a2.016 2.016 0 0 0 2 0l7 -4.008c.619 -.355 1 -1.01 1 -1.718z', 'M12 22v-10', 'M12 12l8.73 -5.04', 'M3.27 6.96l8.73 5.04'],
        'adventure' => ['M8 16l2 -6l6 -2l-2 6l-6 2', 'M3 12a9 9 0 1 0 18 0a9 9 0 1 0 -18 0'],
        'spectator' => ['M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0', 'M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6'],
    ];

    /**
     * Each game mode's axis, numbered clockwise from the top (12 o'clock).
     *
     * @var array<string, int> $axisPositions
     */
    $axisPositions = [
        'spectator' => 0,
        'creative' => 1,
        'adventure' => 2,
        'survival' => 3,
    ];

    /**
     * Where each axis label sits around the chart, matching $axisPositions.
     *
     * @var array<string, string> $labelPlacements
     */
    $labelPlacements = [
        'spectator' => 'col-start-2 row-start-1 items-center text-center',
        'creative' => 'col-start-3 row-start-2 items-start text-left',
        'adventure' => 'col-start-2 row-start-3 items-center text-center',
        'survival' => 'col-start-1 row-start-2 items-end text-right',
    ];

    $formatHours = fn (int $seconds): string => number_format($seconds / 3600, $seconds < 36_000 ? 1 : 0).' hrs';

    /**
     * Radar geometry in a 100×100 viewBox. Values are scaled against the most-played mode so the shape
     * fills the chart; a small inner radius keeps zero-time modes from collapsing the shape to a line.
     */
    $center = 50;
    $outerRadius = 44;
    $innerRadius = 12;
    $axisCount = count($axisPositions);
    $maxSeconds = max(1, ...array_column($breakdown, 'seconds'));
    $pointAt = fn (int $axis, float $distance): array => [
        round($center + $distance * sin($axis / $axisCount * 2 * M_PI), 3),
        round($center - $distance * cos($axis / $axisCount * 2 * M_PI), 3),
    ];
    $ringPoints = fn (float $scale): string => collect(range(0, $axisCount - 1))
        ->map(fn (int $axis): string => implode(',', $pointAt($axis, $innerRadius + ($outerRadius - $innerRadius) * $scale)))
        ->implode(' ');

    /** Points are ordered by axis so the shape's outline is drawn around the chart without crossing itself. */
    $points = collect($breakdown)
        ->map(function (array $gameMode) use ($axisPositions, $pointAt, $innerRadius, $outerRadius, $maxSeconds): array {
            $axis = $axisPositions[$gameMode['key']];
            [$x, $y] = $pointAt($axis, $innerRadius + ($outerRadius - $innerRadius) * ($gameMode['seconds'] / $maxSeconds));
            [$axisEndX, $axisEndY] = $pointAt($axis, $outerRadius);

            return [...$gameMode, 'axis' => $axis, 'x' => $x, 'y' => $y, 'axisEndX' => $axisEndX, 'axisEndY' => $axisEndY];
        })
        ->sortBy('axis')
        ->values();
    $shapePoints = $points->map(fn (array $point): string => $point['x'].','.$point['y'])->implode(' ');
@endphp

<section aria-labelledby="game-mode-heading" {{ $attributes->class(['min-w-0 rounded-2xl border border-white/10 bg-slate-950/60 p-5 shadow-xl shadow-black/20 backdrop-blur-lg sm:p-6']) }}>
    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-200/80">How they play</p>
    <h2 id="game-mode-heading" class="mt-1 text-lg font-bold text-white">Game modes</h2>

    @if ($totalSeconds > 0)
        <div class="mt-5 grid grid-cols-[minmax(max-content,1fr)_minmax(0,12rem)_minmax(max-content,1fr)] grid-rows-[auto_auto_auto] items-center gap-x-3 gap-y-2">
            <div class="col-start-2 row-start-2 aspect-square w-full">
                <svg viewBox="0 0 100 100" class="profile-game-mode__radar size-full overflow-visible" role="img" aria-labelledby="game-mode-heading">
                    @foreach ([1, 0.75, 0.5, 0.25] as $ringScale)
                        <polygon
                            points="{{ $ringPoints($ringScale) }}"
                            @class(['stroke-white/15' => $ringScale === 1, 'stroke-white/[0.07]' => $ringScale !== 1])
                            fill="{{ $ringScale === 1 ? 'rgb(255 255 255 / 0.03)' : 'none' }}"
                            stroke-width="0.5"
                            stroke-linejoin="round"
                        />
                    @endforeach

                    @foreach ($points as $point)
                        <line x1="{{ $center }}" y1="{{ $center }}" x2="{{ $point['axisEndX'] }}" y2="{{ $point['axisEndY'] }}" class="stroke-white/10" stroke-width="0.5" />
                    @endforeach

                    <g class="profile-game-mode__shape">
                        <polygon
                            points="{{ $shapePoints }}"
                            class="fill-amber-400/25 stroke-amber-300"
                            stroke-width="1.2"
                            stroke-linejoin="round"
                        />

                        @foreach ($points as $point)
                            <g class="profile-game-mode__point" data-game-mode-point="{{ $point['key'] }}">
                                <title>{{ $point['label'] }}: {{ $formatHours($point['seconds']) }} ({{ $point['percent'] }}%)</title>
                                <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="6" fill="transparent" />
                                <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="2.2" class="profile-game-mode__dot fill-amber-300 stroke-slate-950" stroke-width="0.8" />
                            </g>
                        @endforeach
                    </g>
                </svg>
            </div>

            @foreach ($breakdown as $gameMode)
                <div @class([
                    'flex min-w-0 flex-col gap-0.5',
                    $labelPlacements[$gameMode['key']],
                    'opacity-40' => $gameMode['seconds'] === 0,
                ])>
                    <span class="flex items-center gap-1.5 text-xs font-semibold text-gray-200">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="size-3.5 shrink-0 text-amber-200/80"
                            aria-hidden="true"
                        >
                            @foreach ($icons[$gameMode['key']] as $iconPath)
                                <path d="{{ $iconPath }}" />
                            @endforeach
                        </svg>
                        {{ $gameMode['label'] }}
                    </span>
                    <span class="text-sm font-bold tabular-nums text-white">{{ $gameMode['percent'] }}%</span>
                    <span class="text-[11px] tabular-nums text-gray-400">{{ $formatHours($gameMode['seconds']) }}</span>
                </div>
            @endforeach
        </div>
    @else
        <p class="mt-5 rounded-xl border border-dashed border-white/15 px-4 py-5 text-sm text-gray-400">
            No game mode time recorded yet.
        </p>
    @endif
</section>
