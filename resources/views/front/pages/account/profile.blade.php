@extends('front.layouts.account-layout')

@use('App\Http\Routes\RoutesWebFront')

@section('title', 'Your Account')
@section('meta_description', 'Manage your Project City Build account profile.')

@section('content')
    <x-front::account-flash />

    <section aria-labelledby="overview-heading">
        <h2 id="overview-heading" class="sr-only">Account overview</h2>
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <x-front::account-stat-tile icon="calendar" label="Member since">
                @if ($account->created_at)
                    @php($daysOnServer = (int) $account->created_at->diffInDays())
                    <time datetime="{{ $account->created_at->toIso8601String() }}">{{ $account->created_at->format('j M Y') }}</time>
                    <p class="mt-0.5 text-sm font-normal text-gray-400">{{ number_format($daysOnServer) }} {{ Str::plural('day', $daysOnServer) }} on the server</p>
                @else
                    <span class="text-gray-400">Unknown</span>
                @endif
            </x-front::account-stat-tile>

            <x-front::account-stat-tile
                icon="shield"
                label="Two-factor"
                :href="route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA)"
                :link-label="$account->is_totp_enabled ? 'Manage' : 'Set up 2FA'"
            >
                @if ($account->is_totp_enabled)
                    <x-front::account-badge tone="success">Enabled</x-front::account-badge>
                @else
                    <x-front::account-badge tone="warning">Not enabled</x-front::account-badge>
                @endif
            </x-front::account-stat-tile>

            <x-front::account-stat-tile
                icon="discord"
                label="Discord"
                :href="route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD)"
                :link-label="$account->discordAccount ? 'Manage' : 'Link Discord'"
            >
                @if ($account->discordAccount)
                    <span class="block truncate">{{ $account->discordAccount->username }}</span>
                @else
                    <span class="text-gray-400">Not linked</span>
                @endif
            </x-front::account-stat-tile>

            <x-front::account-stat-tile
                icon="heart"
                label="Supporter"
                :highlight="$activeDonationPerk !== null"
                :href="$activeDonationPerk ? route(RoutesWebFront::FRONT_ACCOUNT_DONATIONS) : route(RoutesWebFront::FRONT_DONATE)"
                :link-label="$activeDonationPerk ? 'View perks' : 'Become a supporter'"
            >
                @if ($activeDonationPerk)
                    <span class="text-amber-200">{{ ucfirst($activeDonationPerk->donationTier?->name ?? 'Active supporter') }}</span>
                    @if ($activeDonationPerk->expires_at)
                        <p class="mt-0.5 text-sm font-normal text-gray-400">Until {{ $activeDonationPerk->expires_at->format('j M Y') }}</p>
                    @endif
                @else
                    <span class="text-gray-400">No active perks</span>
                @endif
            </x-front::account-stat-tile>
        </div>
    </section>

    <section aria-labelledby="minecraft-accounts-heading" class="mt-10">
        <x-front::account-page-header
            heading-id="minecraft-accounts-heading"
            title="Linked Minecraft accounts"
            description="Linking a Minecraft account applies your website rank in-game."
        />

        @if ($account->minecraftAccount->isEmpty())
            <x-front::empty-state
                icon="broken-chain"
                title="No Minecraft account linked"
                description="Link one in-game to get your rank applied automatically."
                class="mt-0!"
            />
        @else
            <ul class="divide-y divide-white/10 overflow-hidden rounded-xl border border-white/10">
                @foreach ($account->minecraftAccount as $minecraftAccount)
                    <li class="flex flex-col gap-4 bg-white/[0.02] p-4 sm:flex-row sm:items-center">
                        <div class="flex min-w-0 grow items-center gap-4">
                            <img
                                src="https://minotar.net/helm/{{ $minecraftAccount->uuid }}/96"
                                alt=""
                                class="size-12 shrink-0 rounded-lg bg-gray-800 ring-1 ring-white/10"
                                style="image-rendering: pixelated"
                                loading="lazy"
                            >
                            <div class="min-w-0">
                                <h3 class="truncate font-semibold text-white">{{ $minecraftAccount->alias ?? 'No known name' }}</h3>
                                <p class="mt-0.5 truncate font-mono text-xs text-gray-500" title="{{ $minecraftAccount->uuid }}">{{ $minecraftAccount->uuid }}</p>
                                <p class="mt-0.5 text-xs text-gray-400">
                                    @if ($minecraftAccount->last_seen_at)
                                        Last seen <time datetime="{{ $minecraftAccount->last_seen_at->toIso8601String() }}" title="{{ $minecraftAccount->last_seen_at->format('j M Y, g:i A') }}">{{ $minecraftAccount->last_seen_at->diffForHumans() }}</time>
                                    @else
                                        Not seen online yet
                                    @endif
                                </p>
                            </div>
                        </div>

                        <div class="flex shrink-0 gap-2">
                            <a href="{{ route(RoutesWebFront::FRONT_PROFILE_SHOW, $minecraftAccount->uuid) }}" class="form-button form-button--secondary form-button--small grow sm:grow-0">
                                Public profile
                            </a>
                            <form
                                action="{{ route(RoutesWebFront::FRONT_ACCOUNT_GAMES_DELETE, $minecraftAccount) }}"
                                method="post"
                                class="grow sm:grow-0"
                                onsubmit="return window.confirm({{ \Illuminate\Support\Js::from('Unlink '.($minecraftAccount->alias ?? 'this Minecraft account').'? Your rank will no longer apply to it in-game.') }})"
                            >
                                @csrf
                                @method('delete')
                                <x-front::form-button type="submit" variant="danger" size="small" class="w-full">
                                    <x-front::account-icon name="unlink" class="size-4" />
                                    Unlink
                                </x-front::form-button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <p class="mt-4 flex items-start gap-2 text-sm leading-6 text-gray-400">
            <x-front::account-icon name="info-circle" class="mt-0.5 size-4 text-gray-500" />
            <span>To link or switch a Minecraft account, type <x-front::command class="text-amber-200">/sync</x-front::command> in-game and follow the instructions.</span>
        </p>
    </section>
@endsection
