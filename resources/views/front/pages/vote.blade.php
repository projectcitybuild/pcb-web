@extends('front.layouts.root-layout')

@section('title', 'Vote For Us - Project City Build')
@section('meta_title', 'Vote For Project City Build')
@section('meta_description', 'Vote for Project City Build on Minecraft server lists to help us grow and earn in-game currency for every vote.')

@section('body')
    <div class="relative isolate">
        <header class="relative isolate overflow-hidden border-b border-amber-900/50 bg-transparent">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
                <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('{{ Vite::asset('resources/images/bg_survival.webp') }}')"></div>
                <div class="absolute inset-0 bg-gradient-to-r from-gray-950/90 via-gray-950/75 to-gray-950/50"></div>
                <div class="absolute inset-0 bg-gradient-to-b from-gray-950/15 via-transparent to-gray-950/80"></div>
            </div>

            <x-front::navbar variant="clear" />

            <div class="relative mx-auto grid w-full max-w-6xl gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[1.2fr_1fr] lg:items-end lg:gap-16 lg:px-8">
                <div>
                    <h1 class="font-display text-6xl leading-[0.9] tracking-tight text-white drop-shadow-lg sm:text-7xl lg:text-8xl">
                        Vote For<br class="hidden sm:block" /> Our Server
                    </h1>
                    <p class="mt-6 max-w-xl text-base leading-7 text-white drop-shadow sm:text-lg sm:leading-8">
                        Help us climb the server list rankings so more builders can find us.
                    </p>
                    <p class="mt-4 max-w-xl leading-7 text-gray-100 drop-shadow">
                        Every vote rewards you with <strong class="text-amber-200">in-game currency</strong>,
                        and you don't even need to be on the server to vote.
                    </p>
                </div>

                <div class="rounded-2xl border border-white/25 bg-gray-950/60 p-5 shadow-xl shadow-black/20 backdrop-blur-md sm:p-6">
                    <p class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-amber-200">
                        <span aria-hidden="true" class="relative flex size-2">
                            <span class="absolute inline-flex size-full rounded-full bg-amber-400 opacity-75 motion-safe:animate-ping"></span>
                            <span class="relative inline-flex size-2 rounded-full bg-amber-400"></span>
                        </span>
                        {{ $monthName }} voting closes in
                    </p>
                    <time
                        datetime="{{ $monthEndsAt->toIso8601String() }}"
                        data-vote-clock="{{ $monthEndsAt->toIso8601String() }}"
                        class="vote-clock mt-4 grid grid-cols-4 gap-2 sm:gap-3"
                    >
                        <span class="sr-only">{{ $monthTimeRemaining }}</span>
                        @foreach ($monthClock as $unit => $value)
                            <span aria-hidden="true" class="vote-clock__tile">
                                <span class="vote-clock__value" data-vote-clock-unit="{{ $unit }}">{{ $value }}</span>
                                <span class="vote-clock__label">{{ $unit }}</span>
                            </span>
                        @endforeach
                    </time>
                    <div class="mt-5 flex items-center justify-between gap-4 border-t border-white/20 pt-5 text-sm">
                        <span class="text-gray-200">Votes cast this month</span>
                        <span class="text-2xl font-bold text-white">{{ number_format($monthlyVoteTotal) }}</span>
                    </div>
                </div>
            </div>
        </header>

        <main class="bg-transparent text-gray-100">
            <section class="border-t border-gray-800 bg-gray-950/80 py-16 sm:py-20">
                <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-3 lg:px-8">
                    <div class="lg:col-span-2">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Cast your votes</p>
                        <h2 class="mt-3 font-display text-5xl leading-none">Voting Sites</h2>
                        <p class="mt-4 leading-7 text-gray-300">
                            Vote on each site below. Most sites let you vote once every 24 hours, so come back daily to keep the rewards coming.
                        </p>

                        <ul class="mt-8 grid gap-4 sm:grid-cols-2">
                            @foreach ($voteSites as $site)
                                <li>
                                    <a
                                        href="{{ $site['url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="group flex h-full items-center justify-between gap-4 rounded-2xl border border-gray-800 bg-gray-900 p-5 transition duration-200 hover:-translate-y-0.5 hover:border-amber-800 hover:shadow-lg hover:shadow-black/20 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300"
                                    >
                                        <span>
                                            <span class="block font-semibold text-white">{{ $site['name'] }}</span>
                                            <span class="mt-1 block text-sm text-gray-400">Every {{ $site['cooldown_hours'] }} hours</span>
                                        </span>
                                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-amber-400 px-4 py-2 text-sm font-bold text-gray-950 transition group-hover:bg-amber-300">
                                            Vote
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M4.25 5.5a.75.75 0 0 0-.75.75v8.5c0 .414.336.75.75.75h8.5a.75.75 0 0 0 .75-.75v-4a.75.75 0 0 1 1.5 0v4A2.25 2.25 0 0 1 12.75 17h-8.5A2.25 2.25 0 0 1 2 14.75v-8.5A2.25 2.25 0 0 1 4.25 4h5a.75.75 0 0 1 0 1.5h-5Zm7.25-.75a.75.75 0 0 1 .75-.75h3.5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0V6.56l-5.22 5.22a.75.75 0 1 1-1.06-1.06l5.22-5.22H12.25a.75.75 0 0 1-.75-.75Z" clip-rule="evenodd" />
                                            </svg>
                                            <span class="sr-only">(opens in a new tab)</span>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <aside aria-labelledby="recent-votes-heading">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Live activity</p>
                        <h2 id="recent-votes-heading" class="mt-3 font-display text-5xl leading-none">Recent Votes</h2>

                        @if ($recentVotes->isEmpty())
                            <x-front::empty-state icon="users" title="No votes yet" description="Be the first to vote!" />
                        @else
                            <ol class="mt-8 divide-y divide-gray-800 rounded-2xl border border-gray-800 bg-gray-900">
                                @foreach ($recentVotes as $vote)
                                    <li class="flex items-center gap-3 px-4 py-3">
                                        <x-front::vote-player-avatar :player="$vote['player']" class="size-8" />
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold text-white">
                                                <x-front::vote-player-name :player="$vote['player']" />
                                            </p>
                                            <p class="truncate text-xs text-gray-400">voted on {{ $vote['service_name'] }}</p>
                                        </div>
                                        <time
                                            datetime="{{ $vote['voted_at']->toIso8601String() }}"
                                            title="{{ $vote['voted_at']->toDayDateTimeString() }} UTC"
                                            class="shrink-0 text-xs text-gray-500"
                                        >{{ $vote['voted_at']->diffForHumans(short: true) }}</time>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </aside>
                </div>
            </section>

            <section class="border-t border-gray-800 bg-gray-900/80 py-12">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <h2 class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Your standing</h2>

                    @if ($viewerStandings === null)
                        <p class="mt-4 text-gray-300">
                            <a href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_LOGIN) }}" class="font-semibold text-amber-300 underline underline-offset-4 hover:text-amber-200">Log in</a>
                            to see your vote rank and how many times you've voted.
                        </p>
                    @elseif ($viewerStandings->isEmpty())
                        <p class="mt-4 text-gray-300">
                            Your account isn't linked to a Minecraft account yet, so we can't match your votes.
                            <a href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_ACCOUNT_PROFILE) }}" class="font-semibold text-amber-300 underline underline-offset-4 hover:text-amber-200">View your account</a>
                            for details.
                        </p>
                    @else
                        <div class="mt-6 grid gap-4">
                            @foreach ($viewerStandings as $standing)
                                <div class="flex flex-col gap-5 rounded-2xl border border-amber-800/60 bg-gray-950/70 p-5 sm:flex-row sm:items-center sm:p-6">
                                    <div class="flex items-center gap-4 sm:w-1/3">
                                        <x-front::vote-player-avatar :player="$standing['player']" class="size-12" />
                                        <p class="truncate text-lg font-semibold text-white">
                                            <x-front::vote-player-name :player="$standing['player']" />
                                        </p>
                                    </div>
                                    <dl class="grid flex-1 grid-cols-2 gap-4 sm:grid-cols-4">
                                        @foreach (['monthly' => $monthName, 'all_time' => 'All time'] as $period => $label)
                                            <div>
                                                <dt class="text-xs uppercase tracking-wider text-gray-400">{{ $label }} rank</dt>
                                                <dd class="mt-1 text-2xl font-bold text-white">
                                                    {{ $standing[$period]['rank'] === null ? 'Unranked' : '#'.number_format($standing[$period]['rank']) }}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt class="text-xs uppercase tracking-wider text-gray-400">{{ $label }} votes</dt>
                                                <dd class="mt-1 text-2xl font-bold text-white">{{ number_format($standing[$period]['vote_count']) }}</dd>
                                            </div>
                                        @endforeach
                                    </dl>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <section class="border-t border-gray-800 bg-gray-950/80 py-16 sm:py-20">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Top voters</p>
                        <h2 class="mt-3 font-display text-5xl leading-none sm:text-6xl">{{ $monthName }}'s Champions</h2>
                        <p class="mt-4 leading-7 text-gray-300">
                            The race resets at the end of the month &mdash;
                            <span class="font-semibold text-white" data-vote-countdown="{{ $monthEndsAt->toIso8601String() }}">{{ $monthTimeRemaining }}</span>
                            left to claim a spot.
                        </p>
                    </div>

                    @if ($monthlyPodium->isEmpty())
                        <x-front::empty-state icon="users" title="No votes this month yet" description="Vote now to take the top spot." class="mx-auto mt-10 max-w-xl" />
                    @else
                        <x-front::vote-podium :entries="$monthlyPodium" class="mt-14" />
                    @endif
                </div>
            </section>

            <section class="border-t border-gray-800 bg-gray-900/80 py-16 sm:py-20">
                <div class="mx-auto grid max-w-6xl gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
                    @foreach ([
                        ['title' => 'Top Voters This Month', 'entries' => $monthlyLeaderboard, 'empty' => 'No votes this month yet'],
                        ['title' => 'Top Voters of All Time', 'entries' => $allTimeLeaderboard, 'empty' => 'No votes yet'],
                    ] as $leaderboard)
                        <div>
                            <h2 class="font-display text-4xl leading-none">{{ $leaderboard['title'] }}</h2>

                            @if ($leaderboard['entries']->isEmpty())
                                <x-front::empty-state icon="users" :title="$leaderboard['empty']" />
                            @else
                                <div class="mt-6 overflow-hidden rounded-2xl border border-gray-800 bg-gray-950/70">
                                    <table class="w-full text-left text-sm">
                                        <thead class="border-b border-gray-800 text-xs uppercase tracking-wider text-gray-400">
                                            <tr>
                                                <th scope="col" class="w-16 px-4 py-3">Rank</th>
                                                <th scope="col" class="px-4 py-3">Player</th>
                                                <th scope="col" class="px-4 py-3 text-right">Votes</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-800/70">
                                            @foreach ($leaderboard['entries'] as $entry)
                                                <tr class="hover:bg-white/[0.03]">
                                                    <td @class([
                                                        'px-4 py-2.5 font-bold',
                                                        'text-amber-300' => $entry['rank'] === 1,
                                                        'text-gray-300' => $entry['rank'] === 2,
                                                        'text-orange-400' => $entry['rank'] === 3,
                                                        'text-gray-500' => $entry['rank'] > 3,
                                                    ])>#{{ $entry['rank'] }}</td>
                                                    <td class="px-4 py-2.5">
                                                        <span class="flex min-w-0 items-center gap-3">
                                                            <x-front::vote-player-avatar :player="$entry['player']" class="size-6" />
                                                            <span class="truncate font-medium text-white">
                                                                <x-front::vote-player-name :player="$entry['player']" />
                                                            </span>
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-2.5 text-right font-semibold tabular-nums text-white">{{ number_format($entry['vote_count']) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="border-t border-gray-800 bg-gray-950/80 py-16 sm:py-20">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    <div class="mx-auto max-w-2xl text-center">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Hall of fame</p>
                        <h2 class="mt-3 font-display text-5xl leading-none sm:text-6xl">Past Champions</h2>
                        <p class="mt-4 leading-7 text-gray-300">The top voters of the last {{ $pastMonthChampions->count() }} months. Thanks for helping us grow!</p>
                    </div>

                    @php
                        $medalStyles = [
                            1 => 'bg-amber-400/15 text-amber-300 ring-amber-400/50',
                            2 => 'bg-slate-300/10 text-slate-200 ring-slate-300/40',
                            3 => 'bg-orange-500/10 text-orange-400 ring-orange-500/40',
                        ];
                    @endphp
                    <ol class="mx-auto mt-10 max-w-5xl divide-y divide-gray-800 overflow-hidden rounded-2xl border border-gray-800 bg-gray-900/70">
                        @foreach ($pastMonthChampions as $pastMonth)
                            <li class="grid gap-3 px-5 py-4 sm:grid-cols-[10rem_1fr] sm:items-center sm:gap-6">
                                <h3 class="font-display text-2xl leading-none text-white">{{ $pastMonth['month'] }}</h3>

                                @if ($pastMonth['champions']->isEmpty())
                                    <p class="text-sm text-gray-500">No votes this month</p>
                                @else
                                    <ol class="grid gap-2 md:grid-cols-3">
                                        @foreach ($pastMonth['champions'] as $champion)
                                            <li class="flex min-w-0 items-center gap-3 rounded-xl bg-white/[0.03] px-3 py-2">
                                                <span @class([
                                                    'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold ring-1',
                                                    $medalStyles[$champion['rank']],
                                                ])>
                                                    <span class="sr-only">Rank</span>{{ $champion['rank'] }}
                                                </span>
                                                <x-front::vote-player-avatar :player="$champion['player']" class="size-8" />
                                                <span class="min-w-0 flex-1">
                                                    <span class="block truncate text-sm font-semibold text-white">
                                                        <x-front::vote-player-name :player="$champion['player']" />
                                                    </span>
                                                    <span class="block text-xs text-gray-400">
                                                        {{ number_format($champion['vote_count']) }} {{ str('vote')->plural($champion['vote_count']) }}
                                                    </span>
                                                </span>
                                            </li>
                                        @endforeach
                                    </ol>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>
        </main>

        @include('front.components.footer')
    </div>

@endsection
