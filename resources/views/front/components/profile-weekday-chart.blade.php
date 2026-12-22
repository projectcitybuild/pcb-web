@props([
    'weekdays' => [],
])

@php
    $formatHours = fn (int $seconds): string => number_format($seconds / 3600, $seconds < 36_000 ? 1 : 0).' hrs';

    $hasPlayTime = collect($weekdays)->sum('seconds') > 0;
    $busiestWeekday = collect($weekdays)->sortByDesc('seconds')->first();
@endphp

<section aria-labelledby="weekday-heading" {{ $attributes->class(['min-w-0 rounded-2xl border border-white/10 bg-slate-950/60 p-5 shadow-xl shadow-black/20 backdrop-blur-lg sm:p-6']) }}>
    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-200/80">Weekly rhythm</p>
    <h2 id="weekday-heading" class="mt-1 text-lg font-bold text-white">Play time by day</h2>

    @if ($hasPlayTime)
        <p class="mt-1 text-sm text-gray-400">
            Most active on <span class="font-medium text-gray-200">{{ $busiestWeekday['label'] }}s</span> over the past year
        </p>

        <div class="mt-4 grid h-44 grid-cols-7 gap-2 border-b pt-6 border-white/15" aria-hidden="true">
            @foreach ($weekdays as $weekday)
                <div
                    class="group relative flex h-full items-end justify-center"
                    title="{{ $weekday['label'] }}: {{ $formatHours($weekday['seconds']) }}"
                >
                    @if ($weekday['label'] === $busiestWeekday['label'])
                        <span
                            class="absolute left-1/2 -translate-x-1/2 -translate-y-full whitespace-nowrap pb-1 text-[11px] font-semibold tabular-nums text-gray-200"
                            style="bottom: {{ $weekday['percentOfMax'] }}%"
                        >{{ $formatHours($weekday['seconds']) }}</span>
                    @endif
                    <span
                        class="block w-full max-w-6 rounded-t bg-amber-400 transition-colors group-hover:bg-amber-300"
                        style="height: {{ $weekday['seconds'] > 0 ? max(2, $weekday['percentOfMax']) : 0 }}%"
                        data-weekday-bar="{{ $weekday['shortLabel'] }}"
                    ></span>
                </div>
            @endforeach
        </div>
        <div class="mt-2 grid grid-cols-7 gap-2 text-center text-[11px] text-gray-400" aria-hidden="true">
            @foreach ($weekdays as $weekday)
                <span>{{ $weekday['shortLabel'] }}</span>
            @endforeach
        </div>

        <table class="sr-only">
            <caption class="mt-6 text-gray-500 text-sm">Play time per day of the week over the past year</caption>
            <thead>
                <tr>
                    <th scope="col">Day</th>
                    <th scope="col">Play time</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($weekdays as $weekday)
                    <tr>
                        <th scope="row">{{ $weekday['label'] }}</th>
                        <td>{{ $formatHours($weekday['seconds']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="mt-5 rounded-xl border border-dashed border-white/15 px-4 py-5 text-sm text-gray-400">
            No sessions recorded in the past year.
        </p>
    @endif
</section>
