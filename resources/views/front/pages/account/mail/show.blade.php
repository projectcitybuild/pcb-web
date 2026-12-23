@extends('front.layouts.account-layout')

@section('title', 'Read Mail')
@section('meta_description', 'Read mail sent to you on Project City Build.')

@use('App\Http\Routes\RoutesWebFront')
@use('App\Domains\MinecraftPlayerMail\Data\MailCategory')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route(RoutesWebFront::FRONT_ACCOUNT_MAIL) }}" class="text-sm text-gray-400 hover:text-white">&larr; Back to mail</a>

        <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_MAIL_UNREAD, $recipient->id) }}">
            @csrf
            @method('PATCH')
            <x-front::form-button type="submit" variant="secondary" size="small">Mark as unread</x-front::form-button>
        </form>
    </div>

    <x-front::account-flash />

    <article>
        <header class="border-b border-white/10 pb-5">
            @if ($mail->category === MailCategory::ANNOUNCEMENT)
                <x-front::account-badge tone="warning" class="mb-2">Announcement</x-front::account-badge>
            @elseif ($mail->category === MailCategory::SYSTEM)
                <x-front::account-badge class="mb-2">System</x-front::account-badge>
            @endif
            <h2 class="break-words text-xl font-bold text-white sm:text-2xl" data-minimessage="{{ $mail->subject }}">{{ $mail->subject }}</h2>
            <dl class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-gray-400">
                <div>
                    <dt class="inline">From</dt>
                    <dd class="inline text-gray-200">{{ $mail->sender_name }}</dd>
                </div>
                <div>
                    <dt class="inline">To</dt>
                    <dd class="inline text-gray-200">{{ $recipient->player->alias }}</dd>
                </div>
                <div>
                    <dt class="sr-only">Received</dt>
                    <dd class="inline">
                        <time datetime="{{ $recipient->received_at?->toIso8601String() }}" title="{{ $recipient->received_at?->diffForHumans() }}">
                            {{ $recipient->received_at?->format('j M Y, g:i A') }}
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

    @if ($canReply)
        <section aria-labelledby="reply-heading" class="mt-10 border-t border-white/10 pt-6">
            <h3 id="reply-heading" class="font-semibold text-white">Reply to {{ $mail->sender_name }}</h3>

            <form
                method="POST"
                action="{{ route(RoutesWebFront::FRONT_ACCOUNT_MAIL_REPLY, $recipient->id) }}"
                class="mt-4 max-w-2xl space-y-6"
            >
                @csrf

                <x-front::form-field for="subject" label="Subject">
                    <x-front::form-input id="subject" name="subject" maxlength="191" required :value="old('subject', $replySubject)" />
                </x-front::form-field>

                <x-front::form-field for="body" label="Message">
                    <x-front::form-textarea id="body" name="body" rows="6" maxlength="5000" required>{{ old('body') }}</x-front::form-textarea>
                    <p class="form-field__hint">@include('front.pages.account.mail._minimessage-hint')</p>
                </x-front::form-field>

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-gray-500">Preview</p>
                    <div class="mt-2 min-h-12 whitespace-pre-wrap break-words rounded-lg border border-white/10 bg-black/30 p-3 font-mono text-sm text-gray-200" data-minimessage-preview="body"></div>
                </div>

                <x-front::form-button type="submit">Send reply</x-front::form-button>
            </form>
        </section>
    @endif
@endsection
