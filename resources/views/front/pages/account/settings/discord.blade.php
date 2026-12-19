@extends('front.layouts.account-layout')

@use('App\Http\Routes\RoutesWebFront')

@section('title', 'Discord Account')
@section('meta_description', 'Manage the Discord account connected to your Project City Build account.')

@section('content')
    <x-front::account-page-header
        title="Discord"
        description="Link your Discord account to sync your website roles with our Discord server."
    />

    <x-front::account-flash />

    <div class="flex flex-col gap-5 rounded-xl border border-white/10 bg-white/[0.02] p-5 sm:flex-row sm:items-center">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-[#5865F2]/15 text-[#8b93ff] ring-1 ring-[#5865F2]/30">
            <x-front::account-icon name="discord" class="size-6" />
        </span>

        <div class="min-w-0 grow">
            @if ($externalAccount)
                <div class="flex flex-wrap items-center gap-2">
                    <p class="truncate font-semibold text-white">{{ $externalAccount->username }}</p>
                    <x-front::account-badge tone="success">Connected</x-front::account-badge>
                </div>
                <p class="mt-1 text-sm leading-6 text-gray-400">If your Discord roles look out of date, request a sync.</p>
            @else
                <p class="font-semibold text-white">No Discord account linked</p>
                <p class="mt-1 text-sm leading-6 text-gray-400">You'll be asked to sign in to Discord and approve the connection.</p>
            @endif
        </div>

        <div class="flex shrink-0 flex-wrap gap-2">
            @if ($externalAccount)
                <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_SYNC) }}">
                    @csrf
                    <x-front::form-button type="submit" variant="secondary" size="small">
                        <x-front::account-icon name="refresh" class="size-4" />
                        Sync roles
                    </x-front::form-button>
                </form>
                <form
                    method="POST"
                    action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_UNLINK) }}"
                    onsubmit="return window.confirm('Unlink your Discord account? Your roles will no longer sync.')"
                >
                    @csrf
                    @method('DELETE')
                    <x-front::form-button type="submit" variant="danger" size="small">Unlink</x-front::form-button>
                </form>
            @else
                <a href="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DISCORD_CONNECT) }}" class="form-button form-button--small">
                    Link Discord account
                </a>
            @endif
        </div>
    </div>
@endsection
