@extends('front.layouts.account-layout')

@section('title', 'Email Address')
@section('meta_description', 'Update the email address associated with your Project City Build account.')

@section('content')
    <x-front::account-page-header
        title="Email address"
        description="Used to sign in, recover your account and receive important notices."
    />

    <x-front::account-flash />

    <form
        method="post"
        action="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_ACCOUNT_SETTINGS_EMAIL) }}"
        class="max-w-md space-y-6"
    >
        @csrf

        <x-front::form-field
            for="email"
            label="Email address"
            hint="We'll send a confirmation link to the new address. The change applies once you open it."
        >
            <x-front::form-input
                id="email"
                name="email"
                type="email"
                autocomplete="email"
                required
                :value="old('email', Auth::user()->email)"
            />
        </x-front::form-field>

        <x-front::form-field for="password" label="Current password">
            <x-front::form-input id="password" name="password" type="password" autocomplete="current-password" required />
        </x-front::form-field>

        <x-front::form-button type="submit">Update email address</x-front::form-button>
    </form>
@endsection
