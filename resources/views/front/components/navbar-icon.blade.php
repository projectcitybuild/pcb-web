@props([
    'name',
])

@php
    $paths = [
        'appeal' => 'M12 4v16M8 20h8M5 7h14M5 7l-3 7h6zM19 7l-3 7h6z',
        'bans' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM5.6 5.6l12.8 12.8',
        'dashboard' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
        'discord' => 'M4 5h16v11H10l-5 4v-4H4z',
        'document' => 'M6 3h9l4 4v14H6zM9.5 12h6M9.5 16h6',
        'flag' => 'M5 21V4h13l-3 4 3 4H5',
        'leaderboards' => 'M5 20v-7M12 20V5M19 20V9',
        'mail' => 'M3 6h18v12H3zM3 7l9 7 9-7',
        'play' => 'M8 5l11 7-11 7z',
        'portal' => 'M12 6c-2-1.5-5-2-9-2v14c4 0 7 .5 9 2 2-1.5 5-2 9-2V4c-4 0-7 .5-9 2zM12 6v14',
        'profile' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21c0-4 3.5-7 8-7s8 3 8 7',
        'rank-up' => 'M12 20V5M6 11l6-6 6 6',
        'settings' => 'M4 8h9M19 8h1M4 16h1M11 16h9M16 5.5v5M8 13.5v5',
        'shield' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z',
        'sign-out' => 'M14 4h5v16h-5M4 12h11M11 8l4 4-4 4',
        'star' => 'M12 4l2.5 5 5.5.8-4 3.9.9 5.5-4.9-2.6-4.9 2.6.9-5.5-4-3.9 5.5-.8z',
        'volunteer' => 'M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM3 21c0-4 3-7 7-7M17 14v6M14 17h6',
    ];
@endphp

<svg {{ $attributes->class('size-5 shrink-0') }} aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
    <path d="{{ $paths[$name] }}"/>
</svg>
