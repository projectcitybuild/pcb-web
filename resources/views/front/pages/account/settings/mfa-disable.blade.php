@extends('front.layouts.account-layout')

@section('title', 'Disable 2FA')
@section('meta_description', 'Disable two-factor authentication for your Project City Build account.')

@section('content')
    <x-front::account-page-header
        title="Disable two-factor authentication"
        description="Review what will change before turning off this sign-in protection."
    />

    <x-front::account-alert type="error" title="Your account will be less secure">
        You'll no longer need your authenticator app to sign in. You can turn 2FA back on at any time, but you'll need to scan a new code and save a new backup code.
    </x-front::account-alert>

    <form action="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_DISABLE_CONFIRM) }}" method="post" class="mt-8 flex flex-wrap gap-3">
        @csrf
        @method('DELETE')

        <x-front::form-button type="submit" variant="danger-solid">Disable 2FA</x-front::form-button>
        <a href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA) }}" class="form-button form-button--secondary">Cancel</a>
    </form>
@endsection
