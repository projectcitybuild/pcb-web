@props([
    'code',
])

<div {{ $attributes->class(['rounded-xl border border-dashed border-amber-300/40 bg-amber-400/[0.05] p-5 text-center']) }}>
    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-amber-300/80">Backup code</p>
    <p class="mt-2 break-all font-mono text-xl font-bold tracking-wider text-amber-100 select-all sm:text-2xl">{{ $code }}</p>
</div>
