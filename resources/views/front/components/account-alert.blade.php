@props([
    'type' => 'info',
    'title' => null,
])

@php
    $icon = match ($type) {
        'success' => 'check-circle',
        'error' => 'alert-circle',
        'warning' => 'alert-triangle',
        default => 'info-circle',
    };
@endphp

<div
    role="{{ $type === 'error' ? 'alert' : 'status' }}"
    {{ $attributes->class([
        'flex gap-3 rounded-xl border p-4 text-sm leading-6',
        'border-emerald-400/25 bg-emerald-400/[0.06] text-emerald-100' => $type === 'success',
        'border-red-400/30 bg-red-400/[0.07] text-red-100' => $type === 'error',
        'border-amber-400/30 bg-amber-400/[0.07] text-amber-100' => $type === 'warning',
        'border-sky-400/25 bg-sky-400/[0.06] text-sky-100' => $type === 'info',
    ]) }}
>
    <x-front::account-icon :name="$icon" @class([
        'mt-0.5',
        'text-emerald-300' => $type === 'success',
        'text-red-300' => $type === 'error',
        'text-amber-300' => $type === 'warning',
        'text-sky-300' => $type === 'info',
    ]) />
    <div class="min-w-0">
        @if ($title)
            <p class="font-semibold text-white">{{ $title }}</p>
        @endif
        <div @class(['mt-0.5' => $title])>{{ $slot }}</div>
    </div>
</div>
