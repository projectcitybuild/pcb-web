@extends('front.layouts.account-layout')

@section('title', 'Password')
@section('meta_description', 'Update the password for your Project City Build account.')

@section('content')
    <x-front::account-page-header
        title="Password"
        description="Choose a strong password that you don't use anywhere else."
    />

    <x-front::account-flash />

    <form
        method="post"
        action="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_ACCOUNT_SETTINGS_PASSWORD_STORE) }}"
        class="max-w-md space-y-6"
    >
        @csrf

        <x-front::form-field for="old_password" label="Current password">
            <x-front::form-input id="old_password" name="old_password" type="password" autocomplete="current-password" required />
        </x-front::form-field>

        <div class="space-y-6 border-t border-white/10 pt-6">
            <x-front::form-field for="new_password" label="New password">
                <x-front::form-input id="new_password" name="new_password" type="password" autocomplete="new-password" required />
            </x-front::form-field>

            <x-front::form-field for="new_password_confirm" label="Confirm new password">
                <x-front::form-input id="new_password_confirm" name="new_password_confirm" type="password" autocomplete="new-password" required />
            </x-front::form-field>
        </div>

        <x-front::form-button type="submit">Update password</x-front::form-button>
    </form>
@endsection
