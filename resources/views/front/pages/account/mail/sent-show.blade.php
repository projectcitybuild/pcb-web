@extends('front.layouts.account-layout')

@section('title', 'Sent message')
@section('meta_description', 'See mail you sent on Project City Build.')

@use('App\Http\Routes\RoutesWebFront')

@section('content')
    <a href="{{ route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SENT) }}" class="mb-6 inline-block text-sm text-gray-400 hover:text-white">&larr; Back to sent messages</a>

    <article>
        <header class="border-b border-white/10 pb-5">
            <h2 class="break-words text-xl font-bold text-white sm:text-2xl" data-minimessage="{{ $mail->subject }}">{{ $mail->subject }}</h2>
            <dl class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-400">
                <div>
                    <dt class="inline">From</dt>
                    <dd class="inline text-gray-200">{{ $mail->sender_name }}</dd>
                </div>
                <div>
                    <dt class="inline">To</dt>
                    <dd class="inline text-gray-200">{{ $mail->recipients->map(fn ($recipient) => $recipient->player?->alias)->filter()->join(', ') ?: 'Unknown player' }}</dd>
                </div>
                <div>
                    <dt class="sr-only">Sent</dt>
                    <dd class="inline">
                        <time datetime="{{ $mail->created_at?->toIso8601String() }}" title="{{ $mail->created_at?->diffForHumans() }}">
                            {{ $mail->created_at?->format('j M Y, g:i A') }}
                        </time>
                    </dd>
                </div>
            </dl>
        </header>

        <div
            class="mt-5 whitespace-pre-wrap break-words font-mono text-sm leading-6 text-gray-200"
            data-minimessage="{{ $mail->body }}"
        >{{ $mail->body }}</div>
    </article>
@endsection
