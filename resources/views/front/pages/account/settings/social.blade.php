@extends('front.layouts.account-layout')

@section('title', 'Friends & Blocks')
@section('meta_description', 'View the friends, friend requests and blocked players on your Project City Build account.')

@use('App\Http\Routes\RoutesWebFront')

@php
    $listClass = 'divide-y divide-white/10 overflow-hidden rounded-xl border border-white/10';
    $sectionHeadingClass = 'flex items-center gap-2 font-semibold text-white';
@endphp

@section('content')
    <x-front::account-page-header title="Friends & blocks">
        <x-slot:description>
            Add friends and block players in-game with <x-front::command>/friend add &lt;player&gt;</x-front::command>
            and <x-front::command>/block add &lt;player&gt;</x-front::command>. You can manage them here too.
        </x-slot:description>
    </x-front::account-page-header>

    <x-front::account-flash />

    <div class="space-y-10">
        @if ($incomingRequests->isNotEmpty())
            <section aria-labelledby="incoming-requests-heading">
                <h3 id="incoming-requests-heading" class="{{ $sectionHeadingClass }}">
                    Friend requests
                    <x-front::account-badge tone="warning">{{ $incomingRequests->count() }}</x-front::account-badge>
                </h3>
                <ul class="mt-3 {{ $listClass }}">
                    @foreach ($incomingRequests as $entry)
                        <x-front::social-account-row :player="$entry['data']" caption="Sent">
                            <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_ACCEPT, $entry['id']) }}">
                                @csrf
                                <x-front::form-button type="submit" size="small">Accept</x-front::form-button>
                            </form>
                            <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_DECLINE, $entry['id']) }}">
                                @csrf
                                @method('DELETE')
                                <x-front::form-button type="submit" variant="secondary" size="small">Decline</x-front::form-button>
                            </form>
                        </x-front::social-account-row>
                    @endforeach
                </ul>
            </section>
        @endif

        <section aria-labelledby="friends-heading">
            <h3 id="friends-heading" class="{{ $sectionHeadingClass }}">
                Friends
                @if ($friends->isNotEmpty())
                    <x-front::account-badge>{{ $friends->count() }}</x-front::account-badge>
                @endif
            </h3>
            @if ($friends->isEmpty())
                <x-front::empty-state icon="users" title="No friends yet" description="Send a friend request in-game with /friend add <player>." class="mb-0! mt-3!" />
            @else
                <ul class="mt-3 {{ $listClass }}">
                    @foreach ($friends as $entry)
                        <x-front::social-account-row :player="$entry['data']" caption="Friends since">
                            <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_FRIEND_REMOVE, $entry['id']) }}">
                                @csrf
                                @method('DELETE')
                                <x-front::form-button type="submit" variant="danger" size="small">Remove</x-front::form-button>
                            </form>
                        </x-front::social-account-row>
                    @endforeach
                </ul>
            @endif
        </section>

        @if ($outgoingRequests->isNotEmpty())
            <section aria-labelledby="outgoing-requests-heading">
                <h3 id="outgoing-requests-heading" class="{{ $sectionHeadingClass }}">Sent requests</h3>
                <p class="mt-1 text-sm text-gray-400">Requests expire after {{ \App\Models\AccountFriendRequest::EXPIRY_DAYS }} days.</p>
                <ul class="mt-3 {{ $listClass }}">
                    @foreach ($outgoingRequests as $entry)
                        <x-front::social-account-row :player="$entry['data']" caption="Sent">
                            <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_CANCEL, $entry['id']) }}">
                                @csrf
                                @method('DELETE')
                                <x-front::form-button type="submit" variant="secondary" size="small">Cancel request</x-front::form-button>
                            </form>
                        </x-front::social-account-row>
                    @endforeach
                </ul>
            </section>
        @endif

        <section aria-labelledby="blocks-heading">
            <h3 id="blocks-heading" class="{{ $sectionHeadingClass }}">Blocked players</h3>
            <p class="mt-1 text-sm text-gray-400">You won't see each other's chat, join or leave messages, private messages or teleport requests.</p>
            @if ($blocks->isEmpty())
                <x-front::empty-state icon="no-symbol" title="You haven't blocked anyone" class="mb-0! mt-3!" />
            @else
                <ul class="mt-3 {{ $listClass }}">
                    @foreach ($blocks as $entry)
                        <x-front::social-account-row :player="$entry['data']" caption="Blocked">
                            <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_UNBLOCK, $entry['id']) }}">
                                @csrf
                                @method('DELETE')
                                <x-front::form-button type="submit" variant="secondary" size="small">Unblock</x-front::form-button>
                            </form>
                        </x-front::social-account-row>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
