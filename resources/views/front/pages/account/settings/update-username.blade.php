@extends('front.layouts.account-layout')

@section('title', 'Username')
@section('meta_description', 'Update the username for your Project City Build account.')

@section('content')
    <x-front::account-page-header
        title="Username"
        description="The name shown on your account across the website."
    />

    <x-front::account-flash />

    <form
        method="post"
        action="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_ACCOUNT_SETTINGS_USERNAME) }}"
        class="max-w-md space-y-6"
    >
        @csrf

        <x-front::form-field for="username" label="Username">
            <x-front::form-input
                id="username"
                name="username"
                autocomplete="username"
                required
                :value="old('username', Auth::user()->username)"
            />
        </x-front::form-field>

        <x-front::form-button type="submit">Save username</x-front::form-button>
    </form>
@endsection
