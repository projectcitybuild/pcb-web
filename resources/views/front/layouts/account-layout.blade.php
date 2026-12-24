@extends('front.layouts.root-layout')

@use('App\Http\Routes\RoutesWebFront')

@php
    $account = Auth::user();
    $primaryMinecraftUuid = $account->minecraftAccount->first()?->uuid;
    $isSettingsPage = request()->routeIs(RoutesWebFront::FRONT_ACCOUNT_SETTINGS->value.'*');
    $unreadMailCount = app(\App\Domains\MinecraftPlayerMail\UseCases\CountUnreadAccountMail::class)->execute($account);
    $settingsGroups = [
        'Profile' => [
            ['route' => RoutesWebFront::FRONT_ACCOUNT_SETTINGS_USERNAME, 'icon' => 'user', 'label' => 'Username'],
        ],
        'Security' => [
            ['route' => RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL, 'icon' => 'mail', 'label' => 'Email address'],
            ['route' => RoutesWebFront::FRONT_ACCOUNT_SETTINGS_PASSWORD, 'icon' => 'lock', 'label' => 'Password'],
            ['route' => RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA, 'icon' => 'shield', 'label' => 'Two-factor auth', 'badge' => true],
        ],
        'Community' => [
            ['route' => RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL, 'icon' => 'users', 'label' => 'Friends & blocks'],
        ],
        'External' => [
            ['route' => RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD, 'icon' => 'discord', 'label' => 'Discord'],
        ],
        'Billing' => [
            ['route' => RoutesWebFront::FRONT_ACCOUNT_SETTINGS_BILLING, 'icon' => 'credit-card', 'label' => 'Payment methods', 'external' => true],
        ],
        'Danger zone' => [
            ['route' => RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DELETE, 'icon' => 'alert-triangle', 'label' => 'Delete account'],
        ],
    ];
@endphp

@section('body')
    <x-front::navbar />

    <main class="relative isolate overflow-hidden bg-gray-950 pb-16 pt-10 sm:pt-12">
        <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 -z-10 h-80 bg-gradient-to-b from-amber-400/[0.06] via-amber-400/[0.02] to-transparent"></div>

        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <header class="flex items-center gap-4 sm:gap-5">
                @if ($primaryMinecraftUuid)
                    <img
                        src="https://minotar.net/helm/{{ $primaryMinecraftUuid }}/128"
                        alt=""
                        class="size-14 shrink-0 rounded-xl bg-gray-800 ring-1 ring-white/10 sm:size-16"
                        style="image-rendering: pixelated"
                    >
                @else
                    <span aria-hidden="true" class="flex size-14 shrink-0 items-center justify-center rounded-xl bg-gray-800 font-display text-3xl text-amber-300 ring-1 ring-white/10 sm:size-16 sm:text-4xl">
                        {{ mb_strtoupper(mb_substr($account->username, 0, 1)) }}
                    </span>
                @endif

                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Your account</p>
                    <h1 class="truncate font-display text-4xl leading-none tracking-wide text-white sm:text-5xl">{{ $account->username }}</h1>
                    <p class="mt-1 truncate text-sm text-gray-400">
                        {{ $account->email }}
                        @if ($account->created_at)
                            <span class="hidden sm:inline">
                                <span aria-hidden="true" class="px-1.5 text-gray-600">&middot;</span>
                                Member since <time datetime="{{ $account->created_at->toIso8601String() }}">{{ $account->created_at->format('F Y') }}</time>
                            </span>
                        @endif
                    </p>
                </div>
            </header>

            <nav aria-label="Account sections" class="mt-8 flex gap-1 overflow-x-auto border-b border-white/10">
                <x-front::account-tab href="{{ route(RoutesWebFront::FRONT_ACCOUNT_PROFILE) }}" :active="request()->routeIs(RoutesWebFront::FRONT_ACCOUNT_PROFILE->value)">Overview</x-front::account-tab>
                <x-front::account-tab href="{{ route(RoutesWebFront::FRONT_ACCOUNT_MAIL) }}" :active="request()->routeIs(RoutesWebFront::FRONT_ACCOUNT_MAIL->value.'*')">
                    Mail
                    @if ($unreadMailCount > 0)
                        <x-front::account-badge tone="warning" class="ml-2 px-2 text-[10px]">
                            {{ $unreadMailCount }}<span class="sr-only"> unread</span>
                        </x-front::account-badge>
                    @endif
                </x-front::account-tab>
                <x-front::account-tab href="{{ route(RoutesWebFront::FRONT_ACCOUNT_DONATIONS) }}" :active="request()->routeIs(RoutesWebFront::FRONT_ACCOUNT_DONATIONS->value)">Donations</x-front::account-tab>
                <x-front::account-tab href="{{ route(RoutesWebFront::FRONT_ACCOUNT_RECORDS) }}" :active="request()->routeIs(RoutesWebFront::FRONT_ACCOUNT_RECORDS->value)">Records</x-front::account-tab>
                <x-front::account-tab href="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS) }}" :active="$isSettingsPage">Settings</x-front::account-tab>
            </nav>

            <div @class([
                'mt-8 grid gap-6 lg:items-start',
                'lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-8' => $isSettingsPage,
            ])>
                @if ($isSettingsPage)
                    <aside class="-mx-4 min-w-0 sm:-mx-6 lg:sticky lg:top-6 lg:mx-0">
                        <nav aria-label="Account settings" class="overflow-x-auto px-4 sm:px-6 lg:overflow-visible lg:px-0">
                            <div class="flex gap-1 lg:flex-col lg:gap-5">
                                @foreach ($settingsGroups as $groupLabel => $links)
                                    <div class="flex gap-1 lg:flex-col">
                                        <p class="hidden px-3 pb-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-gray-500 lg:block">{{ $groupLabel }}</p>
                                        @foreach ($links as $link)
                                            <x-front::account-nav-link
                                                href="{{ route($link['route']) }}"
                                                :icon="$link['icon']"
                                                :external="$link['external'] ?? false"
                                                :active="request()->routeIs($link['route']->value.'*')"
                                            >
                                                {{ $link['label'] }}
                                                @if ($link['badge'] ?? false)
                                                    <x-front::account-badge :tone="$account->is_totp_enabled ? 'success' : 'neutral'" class="px-2 text-[10px] uppercase tracking-wide">
                                                        {{ $account->is_totp_enabled ? 'On' : 'Off' }}
                                                    </x-front::account-badge>
                                                @endif
                                            </x-front::account-nav-link>
                                        @endforeach
                                    </div>
                                @endforeach
                            </div>
                        </nav>
                        <script>
                            (() => {
                                const settingsNav = document.currentScript.previousElementSibling;
                                const activeLink = settingsNav.querySelector('[aria-current="page"]');
                                if (activeLink && settingsNav.scrollWidth > settingsNav.clientWidth) {
                                    settingsNav.scrollLeft = activeLink.offsetLeft - (settingsNav.clientWidth - activeLink.offsetWidth) / 2;
                                }
                            })();
                        </script>
                    </aside>
                @endif

                <div class="min-w-0 rounded-2xl border border-white/10 bg-gray-900/60 p-5 shadow-xl shadow-black/20 sm:p-8">
                    @yield('content')
                </div>
            </div>
        </div>
    </main>

    <x-front::footer />
@endsection
