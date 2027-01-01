@props([
    'variant' => 'opaque',
])

@php
    use App\Http\Routes\RoutesWebAdmin;
    use App\Http\Routes\RoutesWebFront;
    use App\Http\Routes\RoutesWebRedirects;

    $menus = [
        [
            'id' => 'navbar-new-players',
            'label' => 'New here?',
            'groups' => [
                'Start playing' => [
                    ['href' => route(RoutesWebFront::FRONT_CONNECT), 'icon' => 'play', 'title' => 'Join the server', 'description' => 'Connect to pcbmc.co'],
                    ['href' => config('discord.invite_url'), 'icon' => 'discord', 'title' => 'Discord', 'description' => 'Chat with other players'],
                ],
                'Good to know' => [
                    ['href' => route(RoutesWebRedirects::PORTAL), 'icon' => 'portal', 'title' => 'Portal', 'description' => 'Guides and server information'],
                    ['href' => route(RoutesWebRedirects::RULES), 'icon' => 'document', 'title' => 'Rules', 'description' => 'What is and isn’t allowed'],
                    ['href' => route(RoutesWebRedirects::RANKS), 'icon' => 'star', 'title' => 'Player Ranks', 'description' => 'Every rank you can reach'],
                ],
            ],
        ],
        [
            'id' => 'navbar-players',
            'label' => 'Players',
            'groups' => [
                'Explore' => [
                    ['href' => route(RoutesWebFront::FRONT_LEADERBOARDS), 'icon' => 'leaderboards', 'title' => 'Leaderboards', 'description' => 'Top players by time and blocks'],
                ],
                'Move up' => [
                    ['href' => route(RoutesWebFront::FRONT_RANK_UP), 'icon' => 'rank-up', 'title' => 'Get a Build Rank', 'description' => 'Show us what you can build'],
                    ['href' => route(RoutesWebFront::FRONT_STAFF_APPLY), 'icon' => 'volunteer', 'title' => 'Volunteer as Staff', 'description' => 'Help us run the server'],
                ],
            ],
            'footnote' => ['text' => 'Looking for a retired world?', 'href' => route(RoutesWebRedirects::MAP_ARCHIVE), 'title' => 'Map Archives'],
        ],
        [
            'id' => 'navbar-help',
            'label' => 'Help',
            'groups' => [
                'Find answers' => [
                    ['href' => route(RoutesWebFront::FRONT_CONTACT), 'icon' => 'mail', 'title' => 'Contact Us', 'description' => 'Ask us a question'],
                    ['href' => route(RoutesWebRedirects::STAFF), 'icon' => 'shield', 'title' => 'Meet the Staff', 'description' => 'Our current and past volunteers'],
                ],
                'Bans and reports' => [
                    ['href' => route(RoutesWebFront::REPORT), 'icon' => 'flag', 'title' => 'Report a Player', 'description' => 'Tell staff about bad behaviour'],
                    ['href' => route(RoutesWebFront::FRONT_APPEAL), 'icon' => 'appeal', 'title' => 'Appeal a Ban', 'description' => 'Ask us to lift a ban'],
                    ['href' => route(RoutesWebFront::FRONT_BANLIST), 'icon' => 'bans', 'title' => 'Ban List', 'description' => 'Players who are banned'],
                ],
            ],
        ],
    ];

    $links = [
        ['href' => route(RoutesWebFront::FRONT_MAPS), 'title' => 'Live Maps'],
        ['href' => route(RoutesWebFront::FRONT_VOTE), 'title' => 'Vote'],
        ['href' => route(RoutesWebFront::FRONT_DONATE), 'title' => 'Donate'],
    ];

    $barItem = 'rounded-full px-4 py-2.5 text-[15.5px] font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-300';
    $surface = 'bg-white text-gray-900 dark:bg-[#1e2a3d] dark:text-slate-100 dark:ring-1 dark:ring-white/20';
@endphp

<nav
    aria-label="Main"
    data-sticky-navbar
    data-navbar-menus
    data-variant="{{ $variant }}"
    class="front-navbar relative z-50 w-full {{ $variant != 'opaque' ? '' : 'bg-gray-900/90 backdrop-blur-sm' }}"
>
    <div class="mx-auto flex max-w-screen-2xl flex-wrap items-center justify-between p-4 lg:h-20 lg:flex-nowrap">
        <div class="lg:flex-1">
            <x-logo class="block w-fit" />
        </div>

        <div class="flex items-center justify-end gap-2 lg:order-2 lg:flex-1">
            <button
                type="button"
                data-menu-toggle-target="navbar-menu"
                data-menu-dismiss="outside"
                aria-controls="navbar-menu"
                aria-expanded="false"
                class="{{ $barItem }} inline-flex items-center gap-2 text-white transition-colors hover:bg-white/15 aria-expanded:bg-white/15 lg:hidden"
            >
                Menu
                <x-front::navbar-chevron />
            </button>

            @auth
                @php
                    $profileUuid = Auth::user()->minecraftAccount->first()?->uuid;
                @endphp
                <div class="relative">
                    <button
                        type="button"
                        id="user-menu-button"
                        data-menu-toggle-target="user-dropdown"
                        data-menu-dismiss="outside"
                        aria-controls="user-dropdown"
                        aria-expanded="false"
                        class="flex items-center gap-2.5 rounded-full p-1.5 text-[15.5px] font-medium text-white transition-colors hover:bg-white/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-300 aria-expanded:bg-white/15 lg:pr-4"
                    >
                        <span class="sr-only">Open user menu</span>
                        <x-avatar />
                        <span class="hidden max-w-24 truncate lg:block xl:max-w-44">{{ Auth::user()->username }}</span>
                        <x-front::navbar-chevron class="hidden lg:block" />
                    </button>

                    <div id="user-dropdown" data-navbar-rows class="{{ $surface }} absolute right-0 top-full z-50 mt-3 hidden max-h-[calc(100dvh-6rem)] w-[290px] overflow-y-auto rounded-[18px] p-3 shadow-2xl lg:mt-4">
                        <div class="px-3 pb-3 pt-2">
                            <span class="block truncate font-semibold">{{ Auth::user()->username }}</span>
                            <span class="block truncate text-[13.5px] text-gray-600 dark:text-slate-300">{{ Auth::user()->email }}</span>
                        </div>
                        <x-front::navbar-item :href="route(RoutesWebFront::FRONT_ACCOUNT_PROFILE)" icon="dashboard" title="Dashboard" description="Your account at a glance" />
                        @if ($profileUuid !== null)
                            <x-front::navbar-item :href="route(RoutesWebFront::FRONT_PROFILE_SHOW, $profileUuid)" icon="profile" title="Public Profile" description="How other players see you" />
                        @endif
                        <x-front::navbar-item :href="route(RoutesWebFront::FRONT_ACCOUNT_MAIL)" icon="mail" title="Mail" description="Messages from other players" />
                        <x-front::navbar-item :href="route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS)" icon="settings" title="Settings" description="Email, password and security" />
                        @canany(['access-manage', 'access-review'])
                            <hr class="mx-3 my-2 border-gray-200 dark:border-white/15">
                            @can('access-manage')
                                <x-front::navbar-item :href="route(RoutesWebAdmin::MANAGE_INDEX)" icon="shield" title="Management" description="Players, bans and warnings" />
                            @endcan
                            @can('access-review')
                                <x-front::navbar-item :href="route(RoutesWebAdmin::REVIEW_INDEX)" icon="document" title="Review" description="Applications and appeals" />
                            @endcan
                        @endcanany
                        <hr class="mx-3 my-2 border-gray-200 dark:border-white/15">
                        <x-front::navbar-item :href="route(RoutesWebFront::FRONT_LOGOUT)" icon="sign-out" title="Sign out" description="End your session" />
                    </div>
                </div>
            @else
                <a href="{{ route(RoutesWebFront::FRONT_LOGIN) }}" class="rounded-full bg-white px-[18px] py-2.5 text-[15px] font-medium text-gray-900 transition-colors hover:bg-amber-400 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-300">
                    Sign in
                </a>
            @endauth
        </div>

        {{-- The one background that glides and resizes between the menus. Only used on wide screens. --}}
        <div data-navbar-pane aria-hidden="true" class="navbar-pane {{ $surface }} rounded-[18px] shadow-2xl"></div>

        <ul
            id="navbar-menu"
            class="mt-3 hidden max-h-[calc(100dvh-6rem)] w-full flex-col overflow-y-auto rounded-[18px] bg-white px-3 text-gray-900 shadow-2xl [&:not(.hidden)]:flex lg:order-1 lg:mt-0 lg:flex lg:max-h-none lg:w-auto lg:flex-row lg:items-center lg:gap-1 lg:overflow-visible lg:bg-transparent lg:px-0 lg:text-white lg:shadow-none dark:bg-[#1e2a3d] dark:text-slate-100 dark:ring-1 dark:ring-white/20 lg:dark:bg-transparent lg:dark:ring-0 lg:dark:text-white"
        >
            @foreach ($menus as $menu)
                <li class="order-2 border-t border-gray-200 lg:order-none lg:border-t-0 dark:border-white/15">
                    <button
                        type="button"
                        data-navbar-menu
                        aria-controls="{{ $menu['id'] }}"
                        aria-expanded="false"
                        class="flex w-full items-center justify-between gap-2 rounded-[10px] px-3 py-4 text-xl font-medium focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-400 lg:w-auto lg:rounded-full lg:px-4 lg:py-2.5 lg:text-[15.5px] lg:transition-colors lg:hover:bg-white/15 lg:aria-expanded:bg-white/15"
                    >
                        {{ $menu['label'] }}
                        <x-front::navbar-chevron />
                    </button>

                    <div id="{{ $menu['id'] }}" data-navbar-rows class="navbar-panel pb-3 lg:p-3 lg:text-gray-900 lg:dark:text-slate-100">
                        <div class="grid gap-x-6 gap-y-2 sm:grid-cols-2 lg:grid-cols-[292px_292px] lg:gap-y-0">
                            @foreach ($menu['groups'] as $heading => $items)
                                <div @class(['lg:relative lg:before:absolute lg:before:inset-y-1.5 lg:before:-left-3 lg:before:w-px lg:before:bg-gray-200 lg:dark:before:bg-white/15' => ! $loop->first])>
                                    <p class="px-3 pb-1.5 pt-2 text-sm font-medium text-gray-600 dark:text-slate-300">{{ $heading }}</p>
                                    @foreach ($items as $item)
                                        <x-front::navbar-item :href="$item['href']" :icon="$item['icon']" :title="$item['title']" :description="$item['description']" />
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                        @isset($menu['footnote'])
                            <p class="mx-3 mb-1 mt-2.5 border-t border-gray-200 pt-3 text-sm text-gray-600 dark:border-white/15 dark:text-slate-300">
                                {{ $menu['footnote']['text'] }}
                                <a href="{{ $menu['footnote']['href'] }}" class="font-medium text-gray-900 underline underline-offset-2 dark:text-white">{{ $menu['footnote']['title'] }}</a>
                            </p>
                        @endisset
                    </div>
                </li>
            @endforeach

            @foreach ($links as $link)
                <li @class(['order-1 lg:order-none', 'border-t border-gray-200 lg:border-t-0 dark:border-white/15' => ! $loop->first])>
                    <a
                        href="{{ $link['href'] }}"
                        data-navbar-link
                        class="block rounded-[10px] px-3 py-4 text-xl font-medium decoration-2 underline-offset-[7px] hover:underline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-blue-400 lg:px-4 lg:py-2.5 lg:text-[15.5px]"
                    >{{ $link['title'] }}</a>
                </li>
            @endforeach
        </ul>
    </div>
</nav>
