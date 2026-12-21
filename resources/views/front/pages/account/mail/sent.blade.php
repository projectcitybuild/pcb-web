@extends('front.layouts.account-layout')

@section('title', 'Sent messages')
@section('meta_description', 'See the mail you sent to other Project City Build players.')

@use('App\Http\Routes\RoutesWebFront')

@section('content')
    @include('front.pages.account.mail._mailbox-header')

    <x-front::account-flash />

    @if (! $hasLinkedPlayer)
        <x-front::empty-state
            icon="broken-chain"
            title="No Minecraft account linked"
            description="Link your Minecraft account in-game with /register to receive and send mail."
        />
    @elseif ($sentMail->isEmpty())
        <x-front::empty-state icon="document" title="No sent messages" description="Mail that you send will show here." />
    @else
        <ul class="divide-y divide-white/10 overflow-hidden rounded-xl border border-white/10">
            @foreach ($sentMail as $mail)
                <li>
                    <a href="{{ route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SENT_SHOW, $mail->id) }}" class="block px-4 py-3 hover:bg-white/[0.03] focus-visible:outline-2 focus-visible:outline-amber-400">
                        <span class="block truncate text-gray-200" data-minimessage="{{ $mail->subject }}">{{ $mail->subject }}</span>
                        <span class="mt-0.5 block truncate text-sm text-gray-400">
                            To {{ $mail->recipients->map(fn ($recipient) => $recipient->player?->alias)->filter()->join(', ') ?: 'Unknown player' }}
                            @if ($hasMultiplePlayers)
                                <span aria-hidden="true" class="px-1 text-gray-600">&middot;</span>
                                From {{ $mail->sender?->alias ?? $mail->sender_name }}
                            @endif
                            <span aria-hidden="true" class="px-1 text-gray-600">&middot;</span>
                            <time datetime="{{ $mail->created_at?->toIso8601String() }}" title="{{ $mail->created_at?->format('j M Y, g:i A') }}">
                                {{ $mail->created_at?->diffForHumans() }}
                            </time>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        @if ($sentMail->hasPages())
            <nav aria-label="Sent message pages" class="mt-4 flex justify-between text-sm">
                @if ($sentMail->previousPageUrl())
                    <a href="{{ $sentMail->previousPageUrl() }}" class="form-button form-button--secondary form-button--small">Newer</a>
                @else
                    <span></span>
                @endif
                @if ($sentMail->nextPageUrl())
                    <a href="{{ $sentMail->nextPageUrl() }}" class="form-button form-button--secondary form-button--small">Older</a>
                @endif
            </nav>
        @endif
    @endif
@endsection
