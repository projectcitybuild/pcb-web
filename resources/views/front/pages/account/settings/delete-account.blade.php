@extends('front.layouts.account-layout')

@use('App\Http\Routes\RoutesWebFront')

@section('title', 'Delete Account')
@section('meta_description', 'Permanently delete your Project City Build account.')

@section('content')
    <x-front::account-page-header
        title="Delete account"
        description="Permanently delete your account and remove your personal details."
    />

    <x-front::account-flash />

    <x-front::account-alert type="error" title="What happens when you delete your account">
        <ul class="list-disc space-y-1 pl-4">
            <li>Your account is locked and your Minecraft players are unlinked immediately.</li>
            <li>You will lose your roles, donor perks, badges and currency balance.</li>
            <li>
                A cancelled subscription with time left on it ends when your details are removed, after {{ $graceDays }} days.
                You lose any paid time beyond that, without a refund.
            </li>
            <li>
                After {{ $graceDays }} days your personal details are removed. Until then, staff can restore your account if you ask.
                Past records, such as applications, are scrubbed and show you as "Deleted account".
            </li>
            <li>Bans and warnings stay on your Minecraft players.</li>
        </ul>
    </x-front::account-alert>

    @if ($blockers !== [])
        <div class="mt-8">
            <x-front::account-alert type="error" title="You cannot delete your account yet">
                <ul class="list-disc space-y-1 pl-4">
                    @foreach ($blockers as $blocker)
                        <li>{{ $blocker }}</li>
                    @endforeach
                </ul>
                <p class="mt-2">
                    <a class="underline" href="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_BILLING) }}">Go to billing</a>
                </p>
            </x-front::account-alert>
        </div>
    @else
        <form
            method="post"
            action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_DELETE_CONFIRM) }}"
            class="mt-8 max-w-md space-y-6"
            onsubmit="return window.confirm('Delete your account?')"
        >
            @csrf
            @method('DELETE')

            <x-front::form-field for="password" label="Current password">
                <x-front::form-input id="password" name="password" type="password" autocomplete="current-password" required />
            </x-front::form-field>

            <x-front::form-button type="submit" variant="danger-solid">Delete my account</x-front::form-button>
        </form>
    @endif
@endsection
