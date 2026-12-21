@extends('front.layouts.account-layout')

@section('title', 'Write mail')
@section('meta_description', 'Send mail to another Project City Build player.')

@use('App\Http\Routes\RoutesWebFront')

@section('content')
    <a href="{{ route(RoutesWebFront::FRONT_ACCOUNT_MAIL) }}" class="mb-6 inline-block text-sm text-gray-400 hover:text-white">&larr; Back to mail</a>

    <x-front::account-page-header
        title="Write mail"
        description="The player gets your mail the next time they join the server, or straight away if they are online."
    />

    <x-front::account-flash />

    @if ($senders->isEmpty())
        <x-front::empty-state
            icon="broken-chain"
            title="No Minecraft account linked"
            description="Link your Minecraft account in-game with /register to send mail."
        />
    @else
        <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_MAIL_STORE) }}" class="max-w-2xl space-y-6">
            @csrf

            @if ($senders->count() > 1)
                <x-front::form-field for="sender_player_id" label="From">
                    <select id="sender_player_id" name="sender_player_id" class="form-control">
                        @foreach ($senders as $sender)
                            <option value="{{ $sender->id }}" @selected((int) old('sender_player_id') === $sender->id)>{{ $sender->alias }}</option>
                        @endforeach
                    </select>
                </x-front::form-field>
            @endif

            <x-front::form-field for="recipient" label="To" hint="The Minecraft name of the player.">
                <x-front::form-input
                    id="recipient"
                    name="recipient"
                    maxlength="16"
                    autocomplete="off"
                    required
                    :value="old('recipient', $recipient)"
                    aria-describedby="recipient-status"
                    data-mail-recipient-lookup="{{ route(RoutesWebFront::FRONT_ACCOUNT_MAIL_RECIPIENT) }}"
                />
                <p id="recipient-status" class="mt-2 text-sm" aria-live="polite" data-mail-recipient-status hidden></p>
            </x-front::form-field>

            <x-front::form-field for="subject" label="Subject">
                <x-front::form-input id="subject" name="subject" maxlength="191" required :value="old('subject')" />
            </x-front::form-field>

            <x-front::form-field for="body" label="Message">
                <x-front::form-textarea id="body" name="body" rows="8" maxlength="5000" required>{{ old('body') }}</x-front::form-textarea>
                <p class="form-field__hint">@include('front.pages.account.mail._minimessage-hint')</p>
            </x-front::form-field>

            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Preview</p>
                <div class="mt-2 min-h-12 whitespace-pre-wrap break-words rounded-lg border border-white/10 bg-black/30 p-3 font-mono text-sm text-gray-200" data-minimessage-preview="body"></div>
            </div>

            <x-front::form-button type="submit">Send mail</x-front::form-button>
        </form>
    @endif
@endsection
