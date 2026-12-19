@extends('front.layouts.account-layout')

@use('App\Http\Routes\RoutesWebFront')

@section('title', 'Two-factor Authentication')
@section('meta_description', 'Manage two-factor authentication for your Project City Build account.')

@section('content')
    <x-front::account-page-header
        title="Two-factor authentication"
        description="Protect your account by requiring a one-time code from your authenticator app when you sign in."
    />

    <x-front::account-flash />

    @if (Session::get('mfa_setup_required', false))
        <x-front::account-alert type="warning" title="Two-factor authentication is required" class="mb-6">
            Set up 2FA to use {{ Session::get('mfa_setup_required_feature', 'this feature') }}.
        </x-front::account-alert>
    @endif

    @if (Auth::user()->is_totp_enabled)
        <div class="flex flex-col gap-5 rounded-xl border border-emerald-400/20 bg-emerald-400/[0.04] p-5 sm:flex-row sm:items-center">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-emerald-400/10 text-emerald-300">
                <x-front::account-icon name="shield-check" class="size-6" />
            </span>
            <div class="grow">
                <p class="flex items-center gap-2 font-semibold text-white">
                    Two-factor authentication is on
                </p>
                <p class="mt-1 text-sm leading-6 text-gray-400">You'll need your authenticator app or backup code to sign in.</p>
            </div>
        </div>

        <div class="mt-8 divide-y divide-white/10 rounded-xl border border-white/10">
            <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-semibold text-white">Backup code</h3>
                    <p class="mt-1 text-sm leading-6 text-gray-400">Generate a new code if you've lost yours or think someone else has seen it.</p>
                </div>
                <a href="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_RESET_BACKUP) }}" class="form-button form-button--secondary form-button--small shrink-0">
                    <x-front::account-icon name="refresh" class="size-4" />
                    Regenerate code
                </a>
            </div>
            <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-semibold text-white">Turn off two-factor authentication</h3>
                    <p class="mt-1 text-sm leading-6 text-gray-400">Your account will only be protected by your password.</p>
                </div>
                <a href="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE) }}" class="form-button form-button--danger form-button--small shrink-0">
                    Disable 2FA
                </a>
            </div>
        </div>
    @else
        <div class="flex flex-col gap-5 rounded-xl border border-white/10 bg-white/[0.02] p-5 sm:flex-row sm:items-center">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-lg bg-amber-400/10 text-amber-300">
                <x-front::account-icon name="shield" class="size-6" />
            </span>
            <div class="grow">
                <p class="font-semibold text-white">Two-factor authentication is off</p>
                <p class="mt-1 text-sm leading-6 text-gray-400">It's optional, but it stops anyone who learns your password from signing in.</p>
            </div>
            <form action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_START) }}" method="post" class="shrink-0">
                @csrf
                <x-front::form-button type="submit" size="small" class="w-full">Set up 2FA</x-front::form-button>
            </form>
        </div>
    @endif
@endsection
