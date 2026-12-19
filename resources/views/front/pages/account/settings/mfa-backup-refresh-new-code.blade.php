@extends('front.layouts.account-layout')

@section('title', 'Refresh 2FA Backup')
@section('meta_description', 'View the refreshed backup code for your Project City Build account.')

@section('content')
    <x-front::account-page-header
        title="Your new backup code"
        description="Your old backup code no longer works."
    />

    <x-front::mfa-backup-code :code="$backupCode" />

    <x-front::account-alert type="error" title="Store this code now" class="mt-6">
        This is the only way to get back into your account if you lose your authenticator app.    </x-front::account-alert>

    <a href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA) }}" class="form-button mt-8">
        I've saved it
    </a>
@endsection
