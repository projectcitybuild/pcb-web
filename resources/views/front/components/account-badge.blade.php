@props([
    'tone' => 'neutral',
])

<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset',
    'bg-emerald-400/10 text-emerald-300 ring-emerald-400/20' => $tone === 'success',
    'bg-amber-400/10 text-amber-200 ring-amber-400/25' => $tone === 'warning',
    'bg-red-400/10 text-red-300 ring-red-400/20' => $tone === 'danger',
    'bg-white/5 text-gray-400 ring-white/10' => $tone === 'neutral',
]) }}>{{ $slot }}</span>
