{{-- Shows the session flash messages and the generic `error` validation message used by account pages. --}}
@if (session()->has('success'))
    <x-front::account-alert type="success" class="mb-6">{{ session('success') }}</x-front::account-alert>
@endif

@if (session()->has('error'))
    <x-front::account-alert type="error" class="mb-6">{{ session('error') }}</x-front::account-alert>
@endif

@error('error')
    <x-front::account-alert type="error" class="mb-6">{{ $message }}</x-front::account-alert>
@enderror
