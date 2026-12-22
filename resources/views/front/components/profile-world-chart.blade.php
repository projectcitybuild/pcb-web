@props([
    'worlds' => [],
])

@php
    $formatHours = fn (int $seconds): string => number_format($seconds / 3600, $seconds < 36_000 ? 1 : 0).' hrs';
@endphp

<section aria-labelledby="world-heading" {{ $attributes->class(['min-w-0 rounded-2xl border border-white/10 bg-slate-950/60 p-5 shadow-xl shadow-black/20 backdrop-blur-lg sm:p-6']) }}>
    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-200/80">Where they play</p>
    <h2 id="world-heading" class="mt-1 text-lg font-bold text-white">Time by world</h2>

    @if (count($worlds) > 0)
        <ul class="mt-5 grid gap-4">
            @foreach ($worlds as $world)
                <li
                    class="group min-w-0"
                    title="{{ $world['label'] }}: {{ $formatHours($world['seconds']) }} ({{ $world['percent'] }}%)"
                    data-world-bar
                >
                    <div class="flex items-baseline justify-between gap-4 text-sm">
                        <span @class([
                            'min-w-0 truncate font-semibold',
                            'text-gray-200' => ! $world['isOther'],
                            'text-gray-400' => $world['isOther'],
                        ])>{{ $world['label'] }}</span>
                        <span class="flex shrink-0 items-baseline gap-2 tabular-nums">
                            <span class="text-xs text-gray-400">{{ $formatHours($world['seconds']) }}</span>
                            <span class="w-14 text-right font-bold text-white">{{ $world['percent'] }}%</span>
                        </span>
                    </div>
                    <div class="mt-1.5 h-2.5" aria-hidden="true">
                        <div
                            @class([
                                'h-full rounded-r transition-colors',
                                'bg-amber-400 group-hover:bg-amber-300' => ! $world['isOther'],
                                'bg-slate-500 group-hover:bg-slate-400' => $world['isOther'],
                            ])
                            style="width: {{ max(0.5, $world['percentOfMax']) }}%"
                        ></div>
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <p class="mt-5 rounded-xl border border-dashed border-white/15 px-4 py-5 text-sm text-gray-400">
            No world time recorded yet.
        </p>
    @endif
</section>
