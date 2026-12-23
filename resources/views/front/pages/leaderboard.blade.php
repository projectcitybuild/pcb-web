@extends('front.layouts.root-layout')

@use('App\Domains\MinecraftStats\Data\LeaderboardPeriod')
@use('App\Domains\MinecraftStats\Data\LeaderboardStat')
@use('App\Http\Routes\RoutesWebFront')

@section('title', $stat->label().' Leaderboard')
@section('meta_description', 'See the top players on the Project City Build Minecraft server, ranked by '.strtolower($stat->label()).'. '.$stat->description())
@section('canonical', route(RoutesWebFront::FRONT_LEADERBOARDS, $stat === LeaderboardStat::PLAYTIME ? [] : ['stat' => $stat->value]))

@section('body')
    @php
        $leaderboardUrl = fn (LeaderboardStat $toStat, LeaderboardPeriod $toPeriod): string => route(RoutesWebFront::FRONT_LEADERBOARDS, array_filter([
            'stat' => $toStat === LeaderboardStat::PLAYTIME ? null : $toStat->value,
            'period' => $toStat->supportsPeriods() && $toPeriod !== LeaderboardPeriod::ALL_TIME ? $toPeriod->value : null,
        ]));
    @endphp

    <div class="relative isolate">
        <header class="relative isolate z-40 flex min-h-[30rem] flex-col overflow-hidden border-b border-amber-900/50 bg-gray-950 sm:min-h-[36rem] lg:min-h-[40rem]">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
                <div class="absolute inset-0 bg-cover bg-[center_25%]" style="background-image: url('{{ Vite::asset('resources/images/bg_leaderboard.webp') }}')"></div>
                <div class="absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-gray-950/70 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 h-3/4 bg-gradient-to-t from-gray-950 via-gray-950/75 to-transparent"></div>
                <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_bottom,rgb(3_7_18/0.55),transparent_65%)]"></div>
            </div>

            <x-front::navbar variant="clear" />

            <div class="relative mx-auto mt-auto w-full max-w-3xl px-4 pb-12 pt-40 text-center sm:px-6 sm:pb-16 lg:px-8">
                <p class="text-xs font-bold uppercase tracking-[0.25em] text-amber-300 drop-shadow">Hall of fame</p>
                <h1 class="mt-3 font-display text-6xl leading-[0.9] tracking-tight text-white drop-shadow-[0_4px_12px_rgb(0_0_0/0.6)] sm:text-7xl lg:text-8xl">
                    Leaderboards
                </h1>
                <p class="mx-auto mt-5 max-w-xl text-base leading-7 text-gray-100 drop-shadow sm:text-lg sm:leading-8">
                    See who's putting in the hours, building the most and exploring the furthest.
                </p>
            </div>
        </header>

        <main class="bg-transparent text-gray-100">
            <section class="border-b border-gray-800 bg-gray-950/90">
                <div class="mx-auto flex max-w-6xl flex-col gap-3 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8">
                    <nav aria-label="Leaderboard stat" class="-mx-1 overflow-x-auto">
                        <ul class="flex gap-1 px-1">
                            @foreach ($stats as $statOption)
                                <li>
                                    <a
                                        href="{{ $leaderboardUrl($statOption, $period) }}"
                                        @if ($statOption === $stat) aria-current="page" @endif
                                        @class([
                                            'block whitespace-nowrap rounded-xl px-4 py-2 text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300',
                                            'bg-amber-400 text-gray-950' => $statOption === $stat,
                                            'text-gray-300 hover:bg-white/10 hover:text-white' => $statOption !== $stat,
                                        ])
                                    >{{ $statOption->label() }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>

                    <nav aria-label="Leaderboard time period" class="-mx-1 overflow-x-auto">
                        <ul class="inline-flex gap-1 rounded-xl border border-gray-800 bg-gray-900 p-1 mx-1">
                            @foreach ($periods as $periodOption)
                                <li>
                                    @if ($stat->supportsPeriods())
                                        <a
                                            href="{{ $leaderboardUrl($stat, $periodOption) }}"
                                            @if ($periodOption === $period) aria-current="page" @endif
                                            @class([
                                                'block whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300',
                                                'bg-white/15 text-white' => $periodOption === $period,
                                                'text-gray-400 hover:text-white' => $periodOption !== $period,
                                            ])
                                        >{{ $periodOption->label() }}</a>
                                    @else
                                        <span
                                            aria-disabled="true"
                                            @class([
                                                'block cursor-not-allowed whitespace-nowrap rounded-lg px-3 py-1.5 text-xs font-semibold',
                                                'bg-white/15 text-white' => $periodOption === $period,
                                                'text-gray-600' => $periodOption !== $period,
                                            ])
                                        >{{ $periodOption->label() }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                </div>
            </section>

            <section class="bg-gray-950/80 py-16 sm:py-20">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">{{ $period->label() }}</p>
                        <h2 class="mt-3 font-display text-5xl leading-none sm:text-6xl">{{ $stat->label() }}</h2>
                        <p class="mt-4 leading-7 text-gray-300">{{ $stat->description() }}</p>
                        @unless ($stat->supportsPeriods())
                            <p class="mt-2 text-sm text-gray-500">This stat is only tracked as an all-time total.</p>
                        @endunless
                    </div>

                    <div class="mt-10 grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start">
                        <div class="min-w-0">
                            @if ($leaderboard->isEmpty())
                                <x-front::empty-state icon="users" title="No players to rank yet" description="Hop on the server to claim the top spot." class="my-0" />
                            @else
                                @php
                                    $medalStyles = [
                                        1 => [
                                            'row' => 'leaderboard-champion',
                                            'badge' => 'leaderboard-champion__badge bg-gradient-to-br from-amber-200 to-amber-500 text-amber-950 ring-amber-200/60 shadow-lg shadow-amber-500/40',
                                            'avatar' => 'leaderboard-champion__avatar',
                                            'value' => 'leaderboard-champion__value',
                                        ],
                                        2 => [
                                            'row' => 'bg-gradient-to-r from-slate-300/15 via-slate-300/[0.05] to-transparent shadow-[inset_4px_0_0_var(--color-slate-300)]',
                                            'badge' => 'bg-gradient-to-br from-slate-100 to-slate-400 text-slate-900 ring-slate-100/50 shadow-lg shadow-slate-400/20',
                                            'avatar' => 'ring-2 ring-slate-300/70',
                                            'value' => 'text-slate-100',
                                        ],
                                        3 => [
                                            'row' => 'bg-gradient-to-r from-orange-500/15 via-orange-500/[0.05] to-transparent shadow-[inset_4px_0_0_var(--color-orange-500)]',
                                            'badge' => 'bg-gradient-to-br from-orange-300 to-orange-600 text-orange-950 ring-orange-300/50 shadow-lg shadow-orange-600/25',
                                            'avatar' => 'ring-2 ring-orange-400/70',
                                            'value' => 'text-orange-200',
                                        ],
                                    ];
                                    $championEmbers = [
                                        ['x' => '8%', 'size' => '3px', 'drift' => '6px', 'delay' => '0s', 'duration' => '3.8s'],
                                        ['x' => '19%', 'size' => '2px', 'drift' => '-8px', 'delay' => '1.4s', 'duration' => '4.4s'],
                                        ['x' => '33%', 'size' => '4px', 'drift' => '10px', 'delay' => '2.6s', 'duration' => '3.4s'],
                                        ['x' => '45%', 'size' => '2px', 'drift' => '-4px', 'delay' => '0.8s', 'duration' => '4.8s'],
                                        ['x' => '58%', 'size' => '3px', 'drift' => '8px', 'delay' => '3.2s', 'duration' => '4s'],
                                        ['x' => '71%', 'size' => '2px', 'drift' => '-10px', 'delay' => '2s', 'duration' => '3.6s'],
                                        ['x' => '83%', 'size' => '3px', 'drift' => '4px', 'delay' => '0.4s', 'duration' => '4.2s'],
                                        ['x' => '94%', 'size' => '2px', 'drift' => '-6px', 'delay' => '1.8s', 'duration' => '3.9s'],
                                    ];
                                @endphp

                                <div class="overflow-hidden rounded-2xl border border-gray-800 bg-gray-900/70">
                                    <table class="w-full text-left text-sm">
                                        <thead class="border-b border-gray-800 text-xs uppercase tracking-wider text-gray-400">
                                            <tr>
                                                <th scope="col" class="w-20 px-4 py-3">Rank</th>
                                                <th scope="col" class="px-4 py-3">Player</th>
                                                @if ($showsAfkTime)
                                                    <th scope="col" class="hidden px-4 py-3 text-right sm:table-cell">AFK Time</th>
                                                    <th scope="col" class="hidden px-4 py-3 text-right sm:table-cell">
                                                        <abbr title="Playtime minus AFK time" class="no-underline">Active Time</abbr>
                                                    </th>
                                                @endif
                                                <th scope="col" class="px-4 py-3 text-right">{{ $stat->label() }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-800/70">
                                            @foreach ($leaderboard as $entry)
                                                @php($medal = $medalStyles[$entry['rank']] ?? null)

                                                @if ($medal)
                                                    <tr class="{{ $medal['row'] }}">
                                                        <td class="px-4 py-4">
                                                            <span class="relative inline-flex">
                                                                <span class="flex size-9 items-center justify-center rounded-full text-base font-black ring-2 {{ $medal['badge'] }}">
                                                                    <span class="sr-only">Rank </span>{{ $entry['rank'] }}
                                                                </span>
                                                            </span>
                                                        </td>
                                                        <td class="px-4 py-4">
                                                            @if ($entry['rank'] === 1)
                                                                <span aria-hidden="true" class="leaderboard-champion__embers">
                                                                    @foreach ($championEmbers as $ember)
                                                                        <span style="--ember-x: {{ $ember['x'] }}; --ember-size: {{ $ember['size'] }}; --ember-drift: {{ $ember['drift'] }}; --ember-delay: {{ $ember['delay'] }}; --ember-duration: {{ $ember['duration'] }};"></span>
                                                                    @endforeach
                                                                </span>
                                                            @endif
                                                            <span class="relative flex min-w-0 items-center gap-3">
                                                                <x-front::vote-player-avatar :player="$entry['player']" class="size-10 {{ $medal['avatar'] }}" />
                                                                <span class="truncate text-base font-bold text-white">
                                                                    <x-front::vote-player-name :player="$entry['player']" />
                                                                </span>
                                                            </span>
                                                        </td>
                                                        @if ($showsAfkTime)
                                                            <td class="relative hidden whitespace-nowrap px-4 py-4 text-right tabular-nums text-gray-300 sm:table-cell">{{ $entry['afk_time'] }}</td>
                                                            <td class="relative hidden whitespace-nowrap px-4 py-4 text-right font-semibold tabular-nums text-white sm:table-cell">{{ $entry['active_time'] }}</td>
                                                        @endif
                                                        <td class="whitespace-nowrap px-4 py-4 text-right tabular-nums">
                                                            <span class="text-lg font-bold {{ $medal['value'] }}">{{ $entry['formatted_value'] }}</span>
                                                            <span class="text-gray-400">{{ $entry['unit_label'] }}</span>
                                                        </td>
                                                    </tr>
                                                @else
                                                    <tr class="hover:bg-white/[0.03]">
                                                        <td class="px-4 py-2.5 pl-6 font-bold text-gray-500">#{{ $entry['rank'] }}</td>
                                                        <td class="px-4 py-2.5">
                                                            <span class="flex min-w-0 items-center gap-3">
                                                                <x-front::vote-player-avatar :player="$entry['player']" class="size-6" />
                                                                <span class="truncate font-medium text-white">
                                                                    <x-front::vote-player-name :player="$entry['player']" />
                                                                </span>
                                                            </span>
                                                        </td>
                                                        @if ($showsAfkTime)
                                                            <td class="hidden whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-gray-400 sm:table-cell">{{ $entry['afk_time'] }}</td>
                                                            <td class="hidden whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-gray-300 sm:table-cell">{{ $entry['active_time'] }}</td>
                                                        @endif
                                                        <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums">
                                                            <span class="font-semibold text-white">{{ $entry['formatted_value'] }}</span>
                                                            <span class="text-gray-500">{{ $entry['unit_label'] }}</span>
                                                        </td>
                                                    </tr>
                                                @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                        <aside aria-labelledby="leaderboard-summary-heading" class="rounded-2xl border border-gray-800 bg-gray-900/70 p-5 sm:p-6 lg:sticky lg:top-24">
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Top {{ $leaderboard->count() }} &middot; {{ $period->label() }}</p>
                            <h2 id="leaderboard-summary-heading" class="mt-2 font-display text-3xl leading-none text-white">At a Glance</h2>

                            <dl class="mt-5 grid grid-cols-2 gap-x-4 gap-y-5 sm:grid-cols-3 lg:grid-cols-1 lg:gap-0 lg:divide-y lg:divide-gray-800">
                                @foreach ($summary as $item)
                                    <div class="lg:py-3.5 lg:first:pt-0 lg:last:pb-0">
                                        <dt class="text-xs uppercase tracking-wider text-gray-400">{{ $item['label'] }}</dt>
                                        <dd class="mt-1 flex items-baseline gap-1.5">
                                            <span class="text-2xl font-bold tabular-nums text-white">{{ $item['formatted_value'] }}</span>
                                            @if ($item['unit_label'])
                                                <span class="text-sm text-gray-400">{{ $item['unit_label'] }}</span>
                                            @endif
                                        </dd>
                                        @if ($item['percent'] !== null)
                                            <div aria-hidden="true" class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-800">
                                                <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-amber-300" style="width: {{ min($item['percent'], 100) }}%"></div>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </dl>
                        </aside>
                    </div>
                </div>
            </section>
        </main>

        @include('front.components.footer')
    </div>

@endsection
