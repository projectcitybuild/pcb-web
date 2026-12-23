@extends('front.layouts.root-layout')

@section('title', 'Shop - Project City Build')
@section('meta_description', 'Buy extra perks for your Project City Build account.')

@push('meta')
    <meta name="robots" content="noindex">
@endpush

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
                @if ($errors->any())
                    <x-validation-error class="mb-10">{{ $errors->first() }}</x-validation-error>
                @endif

                @if ($products->isEmpty())
                    <x-front::empty-state icon="gift" title="Nothing for sale yet" class="mx-auto max-w-2xl" />
                @else
                    <ul class="flex flex-wrap justify-center gap-6">
                        @foreach ($products as $product)
                            <li class="flex w-full max-w-md flex-col rounded-2xl border border-amber-900/50 bg-gray-900 p-6 sm:p-8 md:w-[calc(50%-0.75rem)] lg:w-[calc((100%-3rem)/3)]">
                                <div class="flex items-start justify-between gap-4">
                                    <h2 class="min-w-0 pt-1 text-xl font-bold break-words text-white">{{ $product->name }}</h2>
                                    <p class="shrink-0 font-display text-4xl leading-none text-amber-300">{{ $product->formattedPrice() }}</p>
                                </div>

                                @if ($product->description)
                                    <p class="mt-3 text-sm leading-6 text-gray-300">{{ $product->description }}</p>
                                @endif

                                <ul class="mt-6 mb-8 flex flex-1 flex-col gap-4 border-t border-gray-800 pt-6 text-sm text-gray-200">
                                    @foreach ($product->perks as $productPerk)
                                        <li>
                                            <div class="flex items-baseline justify-between gap-3">
                                                <span class="font-semibold text-white">{{ $productPerk->perk->name }}</span>
                                                <span class="shrink-0 text-gray-300">{{ $productPerk->durationLabel() }}</span>
                                            </div>
                                            @if ($productPerk->perk->description)
                                                <p class="mt-1 leading-6 text-gray-400">{{ $productPerk->perk->description }}</p>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>

                                @guest
                                    <x-front::button href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_LOGIN) }}" variant="outlined" size="md">
                                        Log in to buy
                                    </x-front::button>
                                @else
                                    @if ($unavailableMessage = $availability[$product->id]->message())
                                        <p class="rounded-md border border-gray-700 px-4 py-3 text-center text-sm text-gray-400">
                                            {{ $unavailableMessage }}
                                        </p>
                                    @else
                                        <form method="post" action="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_SHOP_CHECKOUT) }}">
                                            @csrf
                                            <input type="hidden" name="product_id" value="{{ $product->id }}">
                                            <x-front::button type="submit" scheme="primary" size="md" class="w-full font-bold" aria-label="Buy {{ $product->name }}">
                                                Buy
                                            </x-front::button>
                                        </form>
                                    @endif
                                @endguest
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </main>

        <x-front::footer />
    </div>
@endsection
