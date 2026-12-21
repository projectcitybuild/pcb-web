{{-- The page header and the Inbox / Sent messages tabs of the mail pages. --}}
@use('App\Http\Routes\RoutesWebFront')

@php
    $mailboxTabs = [
        ['route' => RoutesWebFront::FRONT_ACCOUNT_MAIL, 'label' => 'Inbox', 'active' => request()->routeIs(RoutesWebFront::FRONT_ACCOUNT_MAIL->value, RoutesWebFront::FRONT_ACCOUNT_MAIL_SHOW->value)],
        ['route' => RoutesWebFront::FRONT_ACCOUNT_MAIL_SENT, 'label' => 'Sent messages', 'active' => request()->routeIs(RoutesWebFront::FRONT_ACCOUNT_MAIL_SENT->value.'*')],
    ];
@endphp

<x-front::account-page-header title="Mail" class="mb-4!">
    <x-slot:description>
        Send mail to other players, even when they are offline. You can also use
        <x-front::command>/mail</x-front::command> in-game.
    </x-slot:description>
    @if ($hasLinkedPlayer)
        <x-slot:actions>
            <a href="{{ route(RoutesWebFront::FRONT_ACCOUNT_MAIL_CREATE) }}" class="form-button form-button--small">Write mail</a>
        </x-slot:actions>
    @endif
</x-front::account-page-header>

<nav aria-label="Mailboxes" class="mb-6 flex gap-1">
    @foreach ($mailboxTabs as $tab)
        <a
            href="{{ route($tab['route']) }}"
            @if ($tab['active']) aria-current="page" @endif
            @class([
                'rounded-lg px-3 py-1.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-400',
                'bg-amber-400/10 text-amber-200 ring-1 ring-inset ring-amber-400/25' => $tab['active'],
                'text-gray-400 hover:bg-white/5 hover:text-white' => ! $tab['active'],
            ])
        >{{ $tab['label'] }}</a>
    @endforeach
</nav>
