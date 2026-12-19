@props([
    'player',
])

@if ($player['avatar_url'])
    <img
        src="{{ $player['avatar_url'] }}"
        alt=""
        loading="lazy"
        {{ $attributes->class(['shrink-0 rounded-md bg-gray-800 [image-rendering:pixelated]']) }}
    />
@else
    <span aria-hidden="true" {{ $attributes->class(['shrink-0 rounded-md bg-gray-800']) }}></span>
@endif
