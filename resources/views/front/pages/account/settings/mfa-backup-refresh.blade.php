@extends('front.layouts.account-layout')

@section('title', 'Refresh Backup Code')
@section('meta_description', 'Generate a new two-factor authentication backup code for your Project City Build account.')

@section('content')
    <x-front::account-page-header
        title="Regenerate backup code"
        description="Replace your current recovery code with a new one."
    />

    <x-front::account-alert type="warning" title="Your current backup code will stop working">
        Make sure you can store the new code somewhere safe before you continue.
    </x-front::account-alert>

    <form action="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_RESET_BACKUP_CONFIRM) }}" method="post" class="mt-8 flex flex-wrap gap-3">
        @csrf

        <x-front::form-button type="submit">Generate new code</x-front::form-button>
        <a href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA) }}" class="form-button form-button--secondary">Cancel</a>
    </form>
@endsection
