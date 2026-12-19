@extends('front.layouts.account-layout')

@section('title', 'Friends & Blocks')
@section('meta_description', 'View the friends, friend requests and blocked players on your Project City Build account.')
@section('account_heading', 'Account Settings')
@section('account_description', 'See who you are friends with and who you have blocked in-game.')

@use('App\Http\Routes\RoutesWebFront')

@section('content')
    <h2 class="text-2xl font-bold text-white">Friends &amp; blocks</h2>
    <p class="mt-1 text-sm text-gray-400">
        Add friends and block players in-game with
        <code class="rounded bg-white/5 px-1.5 py-0.5 text-gray-200">/friend add &lt;player&gt;</code> and
        <code class="rounded bg-white/5 px-1.5 py-0.5 text-gray-200">/block add &lt;player&gt;</code>.
        You can manage them here too.
    </p>

    <hr class="my-6 border-white/10" />

    @if(session()->has('success'))
        <x-success-alert>{{ session()->get('success') }}</x-success-alert>
    @endif

    @if(session()->has('error'))
        <p class="mb-4 rounded-xl border border-red-300/20 bg-red-400/5 p-4 text-sm text-red-200" role="alert">{{ session()->get('error') }}</p>
    @endif

    @if($incomingRequests->isNotEmpty())
        <section class="mb-8" aria-labelledby="incoming-requests-heading">
            <h3 id="incoming-requests-heading" class="text-lg font-semibold text-white">
                Friend requests
                <span class="ml-1 rounded-full bg-amber-400/10 px-2 py-0.5 text-xs font-bold text-amber-200">{{ $incomingRequests->count() }}</span>
            </h3>
            <ul class="mt-3 space-y-2">
                @foreach($incomingRequests as $entry)
                    <x-front::social-account-row :player="$entry['data']" caption="Sent">
                        <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_ACCEPT, $entry['id']) }}">
                            @csrf
                            <x-front::button type="submit" scheme="primary" size="md">Accept</x-front::button>
                        </form>
                        <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_DECLINE, $entry['id']) }}">
                            @csrf
                            @method('DELETE')
                            <x-front::button type="submit" variant="outlined" size="md">Decline</x-front::button>
                        </form>
                    </x-front::social-account-row>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="mb-8" aria-labelledby="friends-heading">
        <h3 id="friends-heading" class="text-lg font-semibold text-white">Friends</h3>
        @if($friends->isEmpty())
            <x-front::empty-state icon="document" title="No friends yet" description="Send a friend request in-game with /friend add <player>." />
        @else
            <ul class="mt-3 space-y-2">
                @foreach($friends as $entry)
                    <x-front::social-account-row :player="$entry['data']" caption="Added">
                        <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_FRIEND_REMOVE, $entry['id']) }}">
                            @csrf
                            @method('DELETE')
                            <x-front::button type="submit" variant="outlined" scheme="danger" size="md">Remove</x-front::button>
                        </form>
                    </x-front::social-account-row>
                @endforeach
            </ul>
        @endif
    </section>

    @if($outgoingRequests->isNotEmpty())
        <section class="mb-8" aria-labelledby="outgoing-requests-heading">
            <h3 id="outgoing-requests-heading" class="text-lg font-semibold text-white">Sent requests</h3>
            <p class="mt-1 text-sm text-gray-400">Requests expire after {{ \App\Models\AccountFriendRequest::EXPIRY_DAYS }} days.</p>
            <ul class="mt-3 space-y-2">
                @foreach($outgoingRequests as $entry)
                    <x-front::social-account-row :player="$entry['data']" caption="Sent">
                        <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_CANCEL, $entry['id']) }}">
                            @csrf
                            @method('DELETE')
                            <x-front::button type="submit" variant="outlined" size="md">Cancel</x-front::button>
                        </form>
                    </x-front::social-account-row>
                @endforeach
            </ul>
        </section>
    @endif

    <section aria-labelledby="blocks-heading">
        <h3 id="blocks-heading" class="text-lg font-semibold text-white">Blocked players</h3>
        <p class="mt-1 text-sm text-gray-400">You won't see each other's chat, join or leave messages, private messages or teleport requests.</p>
        @if($blocks->isEmpty())
            <x-front::empty-state icon="document" title="You haven't blocked anyone" />
        @else
            <ul class="mt-3 space-y-2">
                @foreach($blocks as $entry)
                    <x-front::social-account-row :player="$entry['data']" caption="Blocked">
                        <form method="POST" action="{{ route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_UNBLOCK, $entry['id']) }}">
                            @csrf
                            @method('DELETE')
                            <x-front::button type="submit" variant="outlined" size="md">Unblock</x-front::button>
                        </form>
                    </x-front::social-account-row>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
