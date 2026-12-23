@extends('front.layouts.account-layout')

@section('title', 'Mail')
@section('meta_description', 'Read and send mail to other Project City Build players.')

@use('App\Http\Routes\RoutesWebFront')
@use('App\Domains\MinecraftPlayerMail\Data\MailCategory')

@section('content')
    @include('front.pages.account.mail._mailbox-header')

    <x-front::account-flash />

    @if (! $hasLinkedPlayer)
        <x-front::empty-state
            icon="broken-chain"
            title="No Minecraft account linked"
            description="Link your Minecraft account in-game with /register to receive and send mail."
        />
    @elseif ($inbox->isEmpty())
        <x-front::empty-state icon="document" title="No mail yet" description="Mail that you receive will show here." />
    @else
        <ul class="divide-y divide-white/10 overflow-hidden rounded-xl border border-white/10">
            @foreach ($inbox as $recipient)
                @php($isUnread = $recipient->read_at === null)
                <li @class(['flex items-center gap-4 px-4 py-3', 'bg-amber-400/[0.04]' => $isUnread]) data-mail-row>
                    <span @class([
                        'size-2 shrink-0 rounded-full',
                        'bg-amber-400' => $isUnread,
                        'bg-transparent ring-1 ring-white/20' => ! $isUnread,
                    ])>
                        <span class="sr-only">{{ $isUnread ? 'Unread' : 'Read' }}</span>
                    </span>

                    <a href="{{ route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SHOW, $recipient->id) }}" class="min-w-0 flex-1 focus-visible:outline-2 focus-visible:outline-amber-400">
                        <span class="flex items-center gap-2">
                            <span
                                @class(['truncate', 'font-semibold text-white' => $isUnread, 'text-gray-300' => ! $isUnread])
                                data-minimessage="{{ $recipient->mail->subject }}"
                            >{{ $recipient->mail->subject }}</span>
                            @if ($recipient->mail->category === MailCategory::ANNOUNCEMENT)
                                <x-front::account-badge tone="warning">Announcement</x-front::account-badge>
                            @elseif ($recipient->mail->category === MailCategory::SYSTEM)
                                <x-front::account-badge>System</x-front::account-badge>
                            @endif
                        </span>
                        <span class="mt-0.5 block truncate text-sm text-gray-400">
                            From {{ $recipient->mail->sender_name }}
                            @if ($hasMultiplePlayers)
                                <span aria-hidden="true" class="px-1 text-gray-600">&middot;</span>
                                To {{ $recipient->player->alias }}
                            @endif
                            <span aria-hidden="true" class="px-1 text-gray-600">&middot;</span>
                            <time datetime="{{ $recipient->received_at?->toIso8601String() }}" title="{{ $recipient->received_at?->format('j M Y, g:i A') }}">
                                {{ $recipient->received_at?->diffForHumans() }}
                            </time>
                        </span>
                    </a>

                    <form method="POST" action="{{ route($isUnread ? RoutesWebFront::FRONT_ACCOUNT_MAIL_READ : RoutesWebFront::FRONT_ACCOUNT_MAIL_UNREAD, $recipient->id) }}" class="shrink-0">
                        @csrf
                        @method('PATCH')
                        <x-front::form-button type="submit" variant="secondary" size="small">
                            {{ $isUnread ? 'Mark as read' : 'Mark as unread' }}
                        </x-front::form-button>
                    </form>
                </li>
            @endforeach
        </ul>

        @if ($inbox->hasPages())
            <nav aria-label="Mail pages" class="mt-4 flex justify-between text-sm">
                @if ($inbox->previousPageUrl())
                    <a href="{{ $inbox->previousPageUrl() }}" class="form-button form-button--secondary form-button--small">Newer</a>
                @else
                    <span></span>
                @endif
                @if ($inbox->nextPageUrl())
                    <a href="{{ $inbox->nextPageUrl() }}" class="form-button form-button--secondary form-button--small">Older</a>
                @endif
            </nav>
        @endif
    @endif
@endsection
