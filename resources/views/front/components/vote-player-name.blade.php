@props([
    'player',
])

@if ($player['profile_url'])
    <a href="{{ $player['profile_url'] }}" {{ $attributes->class(['hover:text-amber-300 hover:underline underline-offset-4']) }}>{{ $player['name'] }}</a>
@else
    <span {{ $attributes }}>{{ $player['name'] }}</span>
@endif
