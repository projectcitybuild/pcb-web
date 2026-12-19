@extends('front.layouts.account-layout')

@section('title', 'Setup 2FA')
@section('meta_description', 'Set up two-factor authentication for your Project City Build account.')

@php
    $stepNumberClass = 'flex size-8 shrink-0 items-center justify-center rounded-full bg-amber-400/10 text-sm font-bold text-amber-300 ring-1 ring-amber-400/30';
@endphp

@section('content')
    <x-front::account-page-header
        title="Set up two-factor authentication"
        description="Follow each step to secure your account with an authenticator app."
    />

    <x-front::account-flash />

    <form action="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA_FINISH) }}" method="post">
        @csrf

        <ol class="space-y-8">
            <li class="flex gap-4">
                <span class="{{ $stepNumberClass }}" aria-hidden="true">1</span>
                <div class="min-w-0 grow">
                    <h3 class="font-semibold text-white"><span class="sr-only">Step 1: </span>Install an authenticator app</h3>
                    <p class="mt-1 text-sm leading-6 text-gray-400">
                        Any app that supports time-based codes will work, such as
                        <a href="https://www.microsoft.com/en-us/account/authenticator" class="text-amber-300 underline decoration-amber-400/40 underline-offset-4 hover:text-amber-200" target="_blank" rel="noopener">Microsoft Authenticator</a>,
                        Google Authenticator or
                        <a href="https://apps.apple.com/us/app/raivo-authenticator/id1459042137" class="text-amber-300 underline decoration-amber-400/40 underline-offset-4 hover:text-amber-200" target="_blank" rel="noopener">Raivo</a> (iOS).
                    </p>
                </div>
            </li>

            <li class="flex gap-4">
                <span class="{{ $stepNumberClass }}" aria-hidden="true">2</span>
                <div class="min-w-0 grow">
                    <h3 class="font-semibold text-white"><span class="sr-only">Step 2: </span>Save your backup code</h3>
                    <p class="mt-1 text-sm leading-6 text-gray-400">If you ever lose access to your authenticator app, you can use this code to turn off 2FA and get back into your account.</p>

                    <x-front::mfa-backup-code :code="$backupCode" class="mt-4" />

                    <label @class([
                        'mt-4 flex cursor-pointer items-center gap-3 rounded-lg border bg-gray-950/40 p-4 text-sm text-gray-100 transition-colors hover:border-white/20',
                        'border-red-400/50' => $errors->has('backup_saved'),
                        'border-white/10' => ! $errors->has('backup_saved'),
                    ])>
                        <input
                            type="checkbox"
                            name="backup_saved"
                            value="1"
                            class="size-4 rounded border-white/20 bg-gray-800 text-amber-400 focus:ring-amber-400 focus:ring-offset-gray-900"
                            @checked(old('backup_saved', 0) == 1)
                            @error('backup_saved') aria-invalid="true" aria-describedby="backup_saved-error" @enderror
                        >
                        I've saved this code somewhere safe
                    </label>
                    @error('backup_saved')
                        <span id="backup_saved-error" class="form-field__error">{{ $message }}</span>
                    @enderror
                </div>
            </li>

            <li class="flex gap-4">
                <span class="{{ $stepNumberClass }}" aria-hidden="true">3</span>
                <div class="min-w-0 grow">
                    <h3 class="font-semibold text-white"><span class="sr-only">Step 3: </span>Scan the QR code</h3>
                    <p class="mt-1 text-sm leading-6 text-gray-400">Open your authenticator app and scan this code to add your account.</p>

                    <div class="mt-4 flex flex-col gap-5 sm:flex-row sm:items-center">
                        <div class="w-fit shrink-0 rounded-lg bg-white p-2 [&_svg]:size-40">{!! $qrSvg !!}</div>
                        <div class="min-w-0 text-sm text-gray-400">
                            Can't scan it? Enter this key manually instead:
                            <p class="mt-2 break-all rounded-lg border border-white/10 bg-gray-950/50 px-3 py-2 font-mono text-base font-semibold tracking-wider text-gray-100 select-all">{{ $secretKey }}</p>
                        </div>
                    </div>
                </div>
            </li>

            <li class="flex gap-4">
                <span class="{{ $stepNumberClass }}" aria-hidden="true">4</span>
                <div class="min-w-0 grow">
                    <h3 class="font-semibold text-white"><span class="sr-only">Step 4: </span>Enter a code to confirm</h3>
                    <p class="mt-1 text-sm leading-6 text-gray-400">Type the 6-digit code your app is currently showing.</p>

                    <x-front::form-field for="code" label="Authentication code" class="mt-4 max-w-56">
                        <x-front::form-input
                            id="code"
                            name="code"
                            maxlength="6"
                            inputmode="numeric"
                            pattern="[0-9]*"
                            autocomplete="one-time-code"
                            placeholder="000000"
                            class="font-mono text-lg tracking-[0.3em]"
                        />
                    </x-front::form-field>
                </div>
            </li>
        </ol>

        <div class="mt-8 flex flex-wrap gap-3 border-t border-white/10 pt-6">
            <x-front::form-button type="submit">Turn on 2FA</x-front::form-button>
            <a href="{{ route(\App\Http\Routes\RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA) }}" class="form-button form-button--secondary">Cancel</a>
        </div>
    </form>
@endsection
