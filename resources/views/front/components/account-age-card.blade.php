@props([
    'accountAgeInDays',
    'createdAt',
])

<section aria-labelledby="account-age-heading" class="rounded-2xl border border-white/10 bg-slate-950/60 p-5 shadow-xl shadow-black/20 backdrop-blur-lg sm:p-6">
    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-amber-200/80">Membership</p>
    <h2 id="account-age-heading" class="mt-1 text-lg font-bold text-white">Account age</h2>
    @if ($accountAgeInDays !== null)
        <dl class="mt-4 divide-y divide-white/10 text-sm">
            <div class="flex items-center justify-between gap-4 py-3">
                <dt class="text-gray-400">Days on the server</dt>
                <dd class="font-semibold tabular-nums text-gray-100">{{ number_format($accountAgeInDays) }}</dd>
            </div>
            <div class="flex items-center justify-between gap-4 py-3">
                <dt class="text-gray-400">Joined</dt>
                <dd class="text-right font-medium text-gray-100">
                    <time datetime="{{ $createdAt->toIso8601String() }}">{{ $createdAt->format('F j, Y') }}</time>
                    <span class="block text-xs font-normal text-gray-400">({{ $createdAt->diffForHumans() }})</span>
                </dd>
            </div>
        </dl>
    @else
        <p class="mt-4 text-sm text-gray-300">Account age not recorded.</p>
    @endif
</section>
