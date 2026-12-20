@extends('front.layouts.root-layout')

@section('title', 'Donate - Project City Build')
@section('meta_description', 'Support Project City Build and help cover the costs of running our Minecraft servers and community website.')

@php
    $tiers = [
        [
            'key' => 'copper',
            'name' => 'Copper Tier',
            'price' => 4,
            'homes' => 3,
            'description' => 'Stand out and unlock some basic quality-of-life improvements.',
            'accent' => 'text-orange-300',
            'includes' => null,
            'perks' => [
                'Donor rank and in-game title',
                'Donor badge',
                'Custom nickname',
                'Fly and walk speed commands',
            ],
        ],
        [
            'key' => 'iron',
            'name' => 'Iron Tier',
            'price' => 8,
            'homes' => 8,
            'description' => 'Even more cosmetic options and convenience.',
            'accent' => 'text-gray-200',
            'includes' => 'Copper',
            'perks' => [
                ['/tp', '/tppos'],
                ['/ascend', '/thru'],
                'Nickname colors',
            ],
        ],
        [
            'key' => 'diamond',
            'name' => 'Diamond Tier',
            'price' => 15,
            'homes' => 15,
            'description' => 'For those who appreciate what we do and want to give back.',
            'accent' => 'text-cyan-300',
            'includes' => 'Iron',
            'perks' => [],
        ],
    ];
@endphp

@section('body')
    <div class="relative isolate">
        <header class="relative isolate overflow-hidden border-b border-amber-900/50 bg-transparent">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
                <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('{{ Vite::asset('resources/images/bg_donate.webp') }}')"></div>
                <div class="absolute inset-0 bg-gradient-to-r from-gray-950/90 via-gray-950/75 to-gray-950/50 lg:bg-gradient-to-l lg:from-gray-950/90 lg:via-gray-950/70 lg:to-gray-950/40"></div>
                <div class="absolute inset-0 bg-gradient-to-b from-gray-950/15 via-transparent to-gray-950/70"></div>
            </div>

            <x-front::navbar variant="clear" />

            <div class="relative mx-auto grid w-full max-w-6xl gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:min-h-[38rem] lg:grid-cols-2 lg:items-center lg:gap-16 lg:px-8">
                <div class="lg:col-start-2">
                    <h1 class="font-display text-6xl leading-[0.9] tracking-tight text-white drop-shadow-lg sm:text-7xl lg:text-8xl">
                        Help Keep Us<br class="hidden sm:block" /> Online
                    </h1>

                    <p class="mt-6 max-w-xl text-base leading-7 text-white drop-shadow sm:text-lg sm:leading-8">
                        We can only operate thanks to the continuous support of our volunteers and community.
                    </p>
                    <p class="mt-4 max-w-xl leading-7 text-gray-100 drop-shadow">
                        Please consider donating to help us operate for another year. All proceeds go towards the running costs of our servers, infrastructure and websites —
                        <strong class="text-amber-200">nothing goes into our pockets</strong>.
                    </p>

                    <div class="mt-10 rounded-2xl border border-white/25 bg-gray-950/60 p-5 shadow-xl shadow-black/20 backdrop-blur-md sm:p-6">
                        <div class="flex items-end justify-between gap-4 border-b border-white/20 pb-5">
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-amber-200">Annual community goal</p>
                            <p class="font-display text-5xl leading-none text-white">${{ number_format($target_funding) }}</p>
                        </div>
                        <p class="mt-5 mb-3 text-sm font-semibold text-white">Contributions so far this year</p>
                        <x-donation-bar />
                    </div>

                    <a
                        href="#tiers"
                        class="mt-8 inline-flex items-center gap-2 rounded-xl bg-amber-400 px-5 py-3 text-sm font-bold text-gray-950 shadow-lg shadow-black/20 transition hover:-translate-y-0.5 hover:bg-amber-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300"
                    >
                        See donation tiers
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10 3a.75.75 0 0 1 .75.75v10.638l3.96-4.158a.75.75 0 1 1 1.08 1.04l-5.25 5.5a.75.75 0 0 1-1.08 0l-5.25-5.5a.75.75 0 1 1 1.08-1.04l3.96 4.158V3.75A.75.75 0 0 1 10 3Z" clip-rule="evenodd" />
                        </svg>
                    </a>
                </div>
            </div>
        </header>

        <main class="bg-transparent text-gray-100">
            <section id="tiers" class="scroll-mt-8 border-t border-gray-800 bg-gray-950/80 py-16 sm:py-20" aria-labelledby="tiers-heading">
                <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                    @if ($errors->any())
                        <x-validation-error class="mb-10">{{ $errors->first() }}</x-validation-error>
                    @endif

                    <div class="mx-auto mb-10 max-w-2xl text-center sm:mb-14">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Choose your support</p>
                        <h2 id="tiers-heading" class="mt-3 font-display text-5xl leading-none sm:text-6xl">Donation Tiers</h2>
                        <p class="mt-4 leading-7 text-gray-300">
                            Choose the amount that suits you. As a thank you, you'll receive perks based on the amount you donate.
                            Pay once or subscribe monthly — you can pick in the next step.
                        </p>
                    </div>

                    <ul class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($tiers as $tier)
                            <li class="flex flex-col rounded-2xl border border-gray-800 bg-gray-900 p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:border-amber-800 hover:shadow-lg hover:shadow-black/20 sm:p-8">
                                <h3 class="text-sm font-bold uppercase tracking-[0.16em] {{ $tier['accent'] }}">{{ $tier['name'] }}</h3>

                                <p class="mt-4 flex items-baseline gap-1.5">
                                    <span class="text-5xl font-bold tracking-tight text-white">${{ $tier['price'] }}</span>
                                    <span class="text-sm font-medium text-gray-400">per month</span>
                                </p>

                                <p class="mt-4 border-b border-gray-800 pb-6 text-sm leading-6 text-gray-300">
                                    {{ $tier['description'] }}
                                </p>

                                <ul class="mt-6 mb-8 flex flex-1 flex-col gap-3 text-sm text-gray-200">
                                    @if ($tier['includes'])
                                        <li class="font-semibold text-white">Everything in {{ $tier['includes'] }}, plus:</li>
                                    @endif
                                    <li class="flex items-start gap-2.5">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="mt-px size-5 shrink-0 text-amber-400" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M9.293 2.293a1 1 0 0 1 1.414 0l7 7A1 1 0 0 1 17 11h-1v6a1 1 0 0 1-1 1h-2a1 1 0 0 1-1-1v-3a1 1 0 0 0-1-1H9a1 1 0 0 0-1 1v3a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-6H3a1 1 0 0 1-.707-1.707l7-7Z" clip-rule="evenodd" />
                                        </svg>
                                        <span><strong class="text-white">{{ $tier['homes'] }}</strong> additional homes</span>
                                    </li>
                                    @foreach ($tier['perks'] as $perk)
                                        <li class="flex items-start gap-2.5">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="mt-px size-5 shrink-0 text-amber-400" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                                            </svg>
                                            @if (is_array($perk))
                                                <span><x-front::command>{{ $perk[0] }}</x-front::command> and <x-front::command>{{ $perk[1] }}</x-front::command> commands</span>
                                            @else
                                                <span>{{ $perk }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>

                                <x-button
                                    scheme="primary"
                                    class="w-full font-bold transition duration-200 hover:-translate-y-0.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300"
                                    data-donation-dialog-open
                                    data-tier-name="{{ $tier['name'] }}"
                                    data-tier-price="{{ $tier['price'] }}"
                                    data-tier-accent="{{ $tier['accent'] }}"
                                    data-subscription-price-id="{{ config('donations.price_ids.'.$tier['key'].'.subscription') }}"
                                    data-one-time-price-id="{{ config('donations.price_ids.'.$tier['key'].'.one_off') }}"
                                >
                                    Choose {{ $tier['name'] }}
                                </x-button>
                            </li>
                        @endforeach
                    </ul>

                    <p class="mx-auto mt-10 flex max-w-2xl items-start justify-end gap-2 text-center text-xs leading-6 text-gray-400">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="mt-0.5 size-4 shrink-0 text-gray-500" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd" />
                        </svg>
                        <span>
                            Your payment details will be processed by <a href="https://stripe.com" target="_blank" rel="noopener noreferrer" class="text-amber-300 underline decoration-amber-700 underline-offset-2 hover:text-amber-200">Stripe</a>, and only a record of your donation will be stored by PCB.<br />
                    In accordance with data retention laws, <strong>we do not store any credit card or bank account information</strong>.
                        </span>
                    </p>
                </div>
            </section>

            @if ($recent_donations->isNotEmpty())
                <section class="border-t border-gray-800 bg-gray-900" aria-labelledby="supporters-heading">
                    <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
                        <div class="max-w-2xl">
                            <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Thank you</p>
                            <h2 id="supporters-heading" class="mt-3 font-display text-5xl leading-none sm:text-6xl">Recent Supporters</h2>
                            <p class="mt-4 leading-7 text-gray-300">
                                Every donation helps keep PCB online. Thank you to everyone who has chipped in.
                            </p>
                        </div>

                        <div class="data-table-wrap mt-10">
                            <table class="data-table">
                                <thead class="data-table__head">
                                    <tr>
                                        <th scope="col" class="data-table__cell py-3">Supporter</th>
                                        <th scope="col" class="data-table__cell py-3">Date</th>
                                        <th scope="col" class="data-table__cell py-3 text-right">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                @foreach ($recent_donations as $donation)
                                    @php
                                        $isDonorShown = $donation->isDonorShownPublicly();
                                        $minecraftUuid = $isDonorShown ? $donation->account->minecraftAccount->first()?->uuid : null;
                                    @endphp
                                    <tr class="data-table__row">
                                        <td class="data-table__cell">
                                            <div class="flex items-center gap-3">
                                                @if ($minecraftUuid !== null)
                                                    <img width="28" height="28" class="size-7 shrink-0 rounded-md" src="https://minotar.net/helm/{{ $minecraftUuid }}/28" alt="" loading="lazy">
                                                @else
                                                    <span aria-hidden="true" class="flex size-7 shrink-0 items-center justify-center rounded-md bg-gray-800 text-amber-300">
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4">
                                                            <path d="m9.653 16.915-.005-.003-.019-.01a20.759 20.759 0 0 1-1.162-.682 22.045 22.045 0 0 1-2.582-1.9C4.045 12.733 2 10.352 2 7.5a4.5 4.5 0 0 1 8-2.828A4.5 4.5 0 0 1 18 7.5c0 2.852-2.044 5.233-3.885 6.82a22.049 22.049 0 0 1-3.744 2.582l-.019.01-.005.003h-.002a.739.739 0 0 1-.69.001l-.002-.001Z" />
                                                        </svg>
                                                    </span>
                                                @endif
                                                @if ($isDonorShown)
                                                    <span class="truncate font-semibold text-white">{{ $donation->account->username }}</span>
                                                @else
                                                    <span class="font-semibold text-gray-300 italic">Anonymous</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="data-table__cell data-table__muted whitespace-nowrap">
                                            <time datetime="{{ $donation->created_at->toIso8601String() }}" title="{{ $donation->created_at->format('j M Y, g:i A T') }}">{{ $donation->created_at->diffForHumans() }}</time>
                                        </td>
                                        <td class="data-table__cell whitespace-nowrap text-right font-semibold tabular-nums text-amber-200">
                                            {{ $donation->formattedTotalPaidAmount() }}
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            @endif

            <section class="border-t border-gray-800 bg-gray-900" aria-labelledby="faq-heading">
                <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
                    <div class="max-w-2xl">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">A few helpful details</p>
                        <h2 id="faq-heading" class="mt-3 font-display text-5xl leading-none sm:text-6xl">Frequently Asked Questions</h2>
                    </div>

                    <dl class="mt-10 grid gap-x-12 gap-y-10 border-t border-gray-800 pt-10 leading-7 text-gray-300 md:grid-cols-2">
                        <div>
                            <dt class="text-lg font-semibold text-white">Are payment processing fees included?</dt>
                            <dd class="mt-3 space-y-3">
                                <p>Yes. Stripe charges us a processing fee, and we cover that cost ourselves.</p>
                                <p>For example, if you donate $4 for one month, you receive one full month of perks regardless of any fees deducted on our end.</p>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-lg font-semibold text-white">If I cancel my subscription, do I lose my perks immediately?</dt>
                            <dd class="mt-3 space-y-3">
                                <p>No. Your perks remain active until the end of your current billing period (one month from your last successful payment).</p>
                                <p>For example, if you subscribe on August 1st and cancel the same day, you keep your perks until September 1st.</p>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-lg font-semibold text-white">What happens after my donor perks expire?</dt>
                            <dd class="mt-3">
                                <ul class="list-disc space-y-1 pl-5 marker:text-amber-400">
                                    <li>Additional commands (such as navigation commands) will no longer be available if you don’t normally have access to them.</li>
                                    <li>Your home limit returns to the default amount.</li>
                                    <li>Your nickname stays as is.</li>
                                </ul>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-lg font-semibold text-white">What happens if my subscription payment is declined?</dt>
                            <dd class="mt-3 space-y-3">
                                <p>The subscription is cancelled, but your perks stay active until the end of the billing cycle (one month from your last successful payment).</p>
                                <p>You can subscribe again at any time.</p>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-lg font-semibold text-white">What happens to my homes after my perks expire?</dt>
                            <dd class="mt-3">
                                You won’t lose any existing homes, even if you are over the new limit.
                                You just won’t be able to create a new home until you delete enough to fall within the limit.
                            </dd>
                        </div>
                        <div>
                            <dt class="text-lg font-semibold text-white">What if I donate while I already have active perks?</dt>
                            <dd class="mt-3">
                                Durations stack automatically. If you donate again while your perks are still active, your current duration is extended by the appropriate amount.
                            </dd>
                        </div>
                        <div>
                            <dt class="text-lg font-semibold text-white">Can I gift my donor perks to someone else?</dt>
                            <dd class="mt-3">
                                Yes. Please let a staff member know once you have donated so that we can transfer them to the intended recipient.
                            </dd>
                        </div>
                    </dl>
                </div>
            </section>

            <section class="border-t border-gray-800 bg-gray-950" aria-labelledby="legal-heading">
                <div class="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
                    <div class="max-w-2xl">
                        <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-300">Read before donating</p>
                        <h2 id="legal-heading" class="mt-3 font-display text-5xl leading-none sm:text-6xl">Legal</h2>
                    </div>

                    <div class="mt-10 max-w-3xl space-y-5 border-l-2 border-amber-800/60 pl-6 text-sm leading-7 text-gray-400">
                        <p>
                            Payment processors may charge processing fees. These fees are set by the provider and can change at any time, and we have no control over them.
                        </p>
                        <p>
                            We are <strong class="text-gray-200">not a for-profit organization</strong>, and donations are completely voluntary. They are made to support the community and help us keep things running — they are <strong class="text-gray-200">not payments for a specific product or guaranteed service</strong>.
                        </p>
                        <p>
                            We may update or adjust donation perks from time to time. While we always aim to honor the benefits described, there may be situations where features need to be changed, limited, or removed due to technical, financial, or operational reasons. If that happens, we’ll always do our best to handle it fairly and communicate clearly with the community.
                        </p>
                    </div>
                </div>
            </section>
        </main>

        @include('front.components.footer')
    </div>
@endsection

@push('end')
    <div
        id="donation-dialog-app"
        data-authenticated="{{ auth()->check() ? 'true' : 'false' }}"
        data-login-url="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_LOGIN) }}"
        data-checkout-url="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_DONATIONS_CHECKOUT) }}"
        data-csrf-token="{{ csrf_token() }}"
    ></div>
@endpush
