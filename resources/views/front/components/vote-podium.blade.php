@props([
    'entries',
])

@php
    $medals = [
        1 => ['medal' => 'gold', 'title' => 'Gold'],
        2 => ['medal' => 'silver', 'title' => 'Silver'],
        3 => ['medal' => 'bronze', 'title' => 'Bronze'],
    ];
    $sparkles = [
        ['x' => '10%', 'y' => '14%', 'size' => '12px', 'delay' => '0s', 'duration' => '3.2s'],
        ['x' => '86%', 'y' => '10%', 'size' => '16px', 'delay' => '0.9s', 'duration' => '3.8s'],
        ['x' => '20%', 'y' => '52%', 'size' => '8px', 'delay' => '1.7s', 'duration' => '2.9s'],
        ['x' => '80%', 'y' => '44%', 'size' => '11px', 'delay' => '0.4s', 'duration' => '3.4s'],
        ['x' => '48%', 'y' => '6%', 'size' => '7px', 'delay' => '2.2s', 'duration' => '2.6s'],
        ['x' => '91%', 'y' => '72%', 'size' => '9px', 'delay' => '1.3s', 'duration' => '3.1s'],
        ['x' => '7%', 'y' => '82%', 'size' => '14px', 'delay' => '2.7s', 'duration' => '4s'],
        ['x' => '30%', 'y' => '28%', 'size' => '6px', 'delay' => '0.6s', 'duration' => '2.4s'],
        ['x' => '68%', 'y' => '24%', 'size' => '7px', 'delay' => '3s', 'duration' => '2.8s'],
        ['x' => '62%', 'y' => '88%', 'size' => '10px', 'delay' => '1.9s', 'duration' => '3.6s'],
    ];
@endphp

<ol {{ $attributes->class(['vote-podium']) }}>
    @foreach ($entries as $position => $entry)
        @php
            $step = $position + 1;
            $medal = $medals[$entry['rank']];
        @endphp
        <li class="vote-podium__place" data-medal="{{ $medal['medal'] }}" data-step="{{ $step }}">
            @if ($medal['medal'] === 'gold')
                <span aria-hidden="true" class="vote-podium__sparkles">
                    @foreach ($sparkles as $sparkle)
                        <span style="--star-x: {{ $sparkle['x'] }}; --star-y: {{ $sparkle['y'] }}; --star-size: {{ $sparkle['size'] }}; --star-delay: {{ $sparkle['delay'] }}; --star-duration: {{ $sparkle['duration'] }};"></span>
                    @endforeach
                </span>
            @endif

            @if ($entry['player']['profile_url'])
                <a href="{{ $entry['player']['profile_url'] }}" class="vote-podium__player">
            @else
                <div class="vote-podium__player">
            @endif
                <span aria-hidden="true" class="vote-podium__aura"></span>

                @if ($medal['medal'] === 'gold')
                    <svg aria-hidden="true" class="vote-podium__crown" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M2.6 7.2a.75.75 0 0 1 1.19-.6l4.06 3.05 3.5-5.25a.75.75 0 0 1 1.25 0l3.5 5.25 4.06-3.05a.75.75 0 0 1 1.19.6l-1.4 9.8a1.5 1.5 0 0 1-1.49 1.29H5.54a1.5 1.5 0 0 1-1.49-1.29L2.6 7.2Z" />
                        <path d="M5 19.75c0-.41.34-.75.75-.75h12.5a.75.75 0 0 1 0 1.5H5.75a.75.75 0 0 1-.75-.75Z" />
                    </svg>
                @endif

                <div class="vote-podium__avatar">
                    <x-front::vote-player-avatar :player="$entry['player']" />
                </div>

                <p class="vote-podium__name">
                    {{ $entry['player']['name'] }}
                </p>

                <p class="vote-podium__votes">{{ number_format($entry['vote_count']) }}</p>
                <p class="vote-podium__votes-label">{{ str('vote')->plural($entry['vote_count']) }}</p>
            @if ($entry['player']['profile_url'])
                </a>
            @else
                </div>
            @endif

            <div class="vote-podium__block">
                <span aria-hidden="true" class="vote-podium__block-top"></span>
                <div class="vote-podium__block-front">
                    <span class="vote-podium__rank"><span class="sr-only">Rank </span>{{ $entry['rank'] }}</span>
                    <span class="vote-podium__medal">{{ $medal['title'] }}</span>
                </div>
            </div>
        </li>
    @endforeach
</ol>
