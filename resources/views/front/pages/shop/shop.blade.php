@extends('front.layouts.root-layout')

@section('title', 'Shop')
@section('meta_description', 'Spend in-game currency on extras for your Project City Build account.')

@section('body')
    <div class="relative isolate">
        <header class="relative isolate flex h-[clamp(30rem,46vw,46rem)] flex-col overflow-hidden">
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
                <div class="absolute inset-0 bg-cover bg-[center_75%]" style="background-image: url('{{ Vite::asset('resources/images/bg_shop.webp') }}')"></div>
                <div class="absolute inset-x-0 top-0 h-40 bg-gradient-to-b from-gray-950/80 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 h-3/5 bg-gradient-to-t from-gray-950 via-gray-950/75 via-45% to-transparent"></div>
            </div>

            <x-front::navbar variant="clear" />

            <div class="mx-auto mt-auto w-full max-w-3xl px-4 pb-10 text-center sm:px-6 sm:pb-12">
                <h1 class="font-display text-6xl leading-[0.9] tracking-tight text-white drop-shadow-lg sm:text-7xl lg:text-8xl">Shop</h1>
                <p class="mt-4 text-base leading-7 text-balance text-white drop-shadow sm:text-lg sm:leading-8">
                    Extra perks for your account. They apply to every Minecraft player you have linked.
                </p>
                @auth
                    <p class="mt-6 inline-flex items-center gap-3 rounded-full border border-emerald-500/40 bg-gray-950/80 py-2 pr-5 pl-3 text-white">
                        <x-front::currency-icon class="size-8 shrink-0" />
                        <span class="text-sm text-gray-300">In-game currency</span>
                        <span class="text-lg font-bold tabular-nums">{{ number_format(auth()->user()->currency_balance) }}</span>
                    </p>
                @endauth
            </div>
        </header>

        <main class="bg-gray-950 pb-16 text-gray-100 sm:pb-20">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                @if (session('success'))
                    <x-success-alert class="mb-10">{{ session('success') }}</x-success-alert>
                @endif
                @if ($errors->any())
                    <x-validation-error class="mb-10">{{ $errors->first() }}</x-validation-error>
                @endif

                @if ($currencyPacks->isNotEmpty())
                    <section id="currency" class="mb-14 scroll-mt-28">
                        <h2 class="font-display text-4xl leading-none text-white">Get in-game currency</h2>
                        <p class="mt-2 mb-5 text-sm leading-6 text-gray-300">Everything in the shop is paid for with it.</p>
                        <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($currencyPacks as $currencyPack)
                                <li class="flex flex-col rounded-2xl border border-emerald-500/40 bg-gray-900 p-5">
                                    <h3 class="flex items-center gap-3 text-2xl font-bold text-white tabular-nums">
                                        <x-front::currency-icon class="size-9 shrink-0" />
                                        {{ number_format($currencyPack->currency_amount) }}
                                    </h3>
                                    <p class="mt-2 mb-5 flex-1 text-sm leading-6 text-gray-300">{{ $currencyPack->description ?? $currencyPack->name }}</p>
                                    @guest
                                        <x-front::button href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_LOGIN) }}" variant="outlined" size="md">
                                            Log in to buy for {{ $currencyPack->formattedPrice() }}
                                        </x-front::button>
                                    @else
                                        <form method="post" action="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_SHOP_CHECKOUT) }}">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $currencyPack->id }}">
                                            <x-front::button type="submit" scheme="primary" size="md" class="w-full font-bold" aria-label="Buy {{ $currencyPack->name }} for {{ $currencyPack->formattedPrice() }}">
                                                Buy for {{ $currencyPack->formattedPrice() }}
                                            </x-front::button>
                                        </form>
                                    @endguest
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($sections->isEmpty())
                    <x-front::empty-state icon="gift" title="Nothing for sale yet" class="mx-auto max-w-2xl" />
                @else
                    <p class="mx-auto mb-8 max-w-2xl text-center text-sm leading-6 text-balance text-gray-300">
                        Bought a cosmetic? Use the <code class="rounded bg-gray-800 px-1.5 py-0.5 font-mono text-amber-300">/loadout</code> command in Minecraft to equip it.
                    </p>
                    <nav aria-label="Shop sections" class="mb-12">
                        <ul class="flex flex-wrap justify-center gap-2">
                            @foreach ($sections->keys() as $title)
                                <li>
                                    <a href="#{{ Str::slug($title) }}" class="block rounded-full border border-gray-700 px-3.5 py-1.5 text-sm text-gray-200 hover:border-amber-300 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-300">{{ $title }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>

                    @foreach ($sections as $title => $items)
                        <section
                            id="{{ Str::slug($title) }}"
                            @if ($playerUuid) data-player-uuid="{{ $playerUuid }}" @endif
                            class="mb-14 scroll-mt-28 last:mb-0"
                        >
                            <h2 class="mb-5 font-display text-4xl leading-none text-white">{{ $title }}</h2>
                            <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                                @foreach ($items as $item)
                                    <li class="flex flex-col rounded-2xl border border-amber-900/50 bg-gray-900 p-4">
                                        <div class="flex items-start justify-between gap-3">
                                            <h3 class="min-w-0 font-bold break-words text-white">{{ $item->name }}</h3>
                                            <p class="flex shrink-0 items-center gap-1 font-bold text-emerald-300 tabular-nums">
                                                <x-front::currency-icon class="size-5" />
                                                {{ number_format($item->price) }}
                                                <span class="sr-only">in-game currency</span>
                                            </p>
                                        </div>

                                        @foreach ($item->publishedCosmetics() as $cosmetic)
                                            <x-front::cosmetic-preview :cosmetic="$cosmetic" class="order-first mb-4" />
                                        @endforeach

                                        @if ($item->description)
                                            <p class="mt-2 text-sm leading-6 text-gray-300">{{ $item->description }}</p>
                                        @endif

                                        <ul class="mt-2 mb-5 flex flex-1 flex-col gap-2 text-sm text-gray-300">
                                            @foreach ($item->perks as $itemPerk)
                                                <li>
                                                    <div class="flex items-baseline justify-between gap-3">
                                                        {{-- An item with one perk often has the name of that perk --}}
                                                        @if ($itemPerk->perk->name !== $item->name)
                                                            <span class="font-semibold text-white">{{ $itemPerk->perk->name }}</span>
                                                        @endif
                                                        <span class="shrink-0">{{ $itemPerk->durationLabel() }}</span>
                                                    </div>
                                                    @if ($itemPerk->perk->description)
                                                        <p class="mt-1 leading-6 text-gray-400">{{ $itemPerk->perk->description }}</p>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>

                                        @guest
                                            <x-front::button href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_LOGIN) }}" variant="outlined" size="md">
                                                Log in to buy
                                            </x-front::button>
                                        @else
                                            @php($missing = $item->price - auth()->user()->currency_balance)
                                            @if ($unavailableMessage = $availability[$item->id]->message())
                                                <p class="rounded-md border border-gray-700 px-4 py-3 text-center text-sm text-gray-400">
                                                    {{ $unavailableMessage }}
                                                </p>
                                            @elseif ($missing > 0)
                                                <a href="#currency" class="rounded-md border border-gray-700 px-4 py-3 text-center text-sm text-gray-300 hover:border-emerald-400 hover:text-white">
                                                    You need {{ number_format($missing) }} more
                                                </a>
                                            @else
                                                <form
                                                    method="post"
                                                    action="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_SHOP_BUY) }}"
                                                    data-confirm="Buy {{ $item->name }} for {{ number_format($item->price) }} in-game currency?"
                                                >
                                                    @csrf
                                                    <input type="hidden" name="shop_item_id" value="{{ $item->id }}">
                                                    <input type="hidden" name="price" value="{{ $item->price }}">
                                                    <input type="hidden" name="idempotency_key" value="{{ Str::uuid() }}">
                                                    <x-front::button type="submit" scheme="primary" size="md" class="w-full font-bold" aria-label="Buy {{ $item->name }}">
                                                        Buy
                                                    </x-front::button>
                                                </form>
                                            @endif
                                        @endguest
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                @endif
            </div>
        </main>

        <x-front::footer />
    </div>
@endsection
