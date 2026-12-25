<?php

/**
 * Renders the public (Blade) pages to HTML files for the visual regression tests.
 *
 *   php tests/Visual/support/render-front-pages.php {publicDirectory} {origin} {now}
 *
 * Each page is requested through the HTTP kernel of a fresh application, so its real route, middleware
 * and controller run. Nothing outside the process is used: sessions and the cache are kept in memory, and
 * the database is unreachable, so a page that starts querying it fails here instead of depending on local
 * data. Pages that need records are given unsaved models.
 *
 * {publicDirectory} holds the front-end build, and the pages are written to its `pages` directory.
 */

use App\Domains\Donations\Data\AnnualDonations;
use App\Domains\Donations\UseCases\GetAnnualDonationStats;
use App\Domains\MinecraftPlayerMail\UseCases\CountUnreadAccountMail;
use App\Domains\MinecraftStats\Data\LeaderboardPeriod;
use App\Domains\MinecraftStats\Data\LeaderboardStat;
use App\Domains\MinecraftStats\PlayerActivityCalendar;
use App\Domains\MinecraftStats\PlayerProfileSummary;
use App\Http\Data\Api\v3\Players\Social\SocialAccountData;
use App\Http\Middleware\MfaAuthenticated;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\Badge;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\ExternalAccount;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerSession;
use App\Models\Role;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

require __DIR__.'/../../../vendor/autoload.php';

[, $publicDirectory, $origin, $now] = $argv;

$environment = [
    'APP_COMMIT_SHA' => 'visual-test',
    'APP_ENV' => 'testing',
    'APP_KEY' => 'base64:'.base64_encode(str_repeat('v', 32)),
    'APP_URL' => $origin,
    'CACHE_DRIVER' => 'array',
    'CACHE_STORE' => 'array',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '1',
    'MAIL_MAILER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'SENTRY_LARAVEL_DSN' => '',
    'SESSION_DRIVER' => 'array',
    'TELESCOPE_ENABLED' => 'false',
];
foreach ($environment as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;
}

function bootApplication(string $publicDirectory, string $origin, string $now): Application
{
    $app = require __DIR__.'/../../../bootstrap/app.php';
    $app->loadEnvironmentFrom('.env.example'); // The same everywhere, unlike a developer's .env
    $app->usePublicPath($publicDirectory);
    $app->instance('request', Request::create($origin));
    $app->make(Kernel::class)->bootstrap();

    Carbon::setTestNow($now);
    Http::preventStrayRequests();

    // The footer shows the funding progress on most pages
    Cache::forever(GetAnnualDonationStats::CACHE_KEY, new AnnualDonations(
        fundingGoalAmount: 1000,
        remainingAmountToReachGoal: 600,
        amountRaisedThisYear: 400,
        donationCountThisYear: 2,
    ));

    return $app;
}

/**
 * @param  array<string, string>  $input
 */
function sendRequest(Application $app, string $url, string $method = 'GET', array $input = [], int $expectedStatus = 200): string
{
    $request = Request::create($url, $method, $input, server: ['HTTP_REFERER' => $url]);
    $response = $app->make(Kernel::class)->handle($request);

    if ($response->getStatusCode() !== $expectedStatus) {
        throw new RuntimeException(
            "{$method} {$url} responded with {$response->getStatusCode()} instead of {$expectedStatus}",
            previous: $response->exception ?? null,
        );
    }

    return (string) $response->getContent();
}

/**
 * @param  array<string, mixed>  $attributes
 */
function signIn(array $attributes = []): void
{
    $account = Account::factory()->make([
        'id' => 1,
        'email' => 'visual@example.com',
        'username' => 'VisualTester',
        ...$attributes,
    ]);
    $account->setRelation('minecraftAccount', $account->newCollection());

    Auth::setUser($account);
    Gate::before(fn (): bool => false); // Permissions are stored in the database
}

function signInAwaitingMfa(): void
{
    signIn(['is_totp_enabled' => true]);
    Session::put(MfaAuthenticated::NEEDS_MFA_KEY, true);
}

/**
 * Renders a view whose controller looks up records, behind the same middleware as the real page.
 *
 * @param  array<string, mixed>  $data
 * @param  RoutesWebFront|null  $routeName  The route of the real page, when its navigation marks the current page
 */
function renderView(Application $app, string $origin, string $view, array $data, ?RoutesWebFront $routeName = null): string
{
    $route = Route::middleware('web')->get('visual-test-view', fn () => view($view, $data));

    if ($routeName !== null) {
        $route->name($routeName);
    }

    return sendRequest($app, $origin.'/visual-test-view');
}

function recentDonation(?string $publicUsername, int $amountInCents, string $donatedAt): Donation
{
    $donation = Donation::factory()->make([
        'amount' => $amountInCents,
        'is_public' => $publicUsername !== null,
        'created_at' => $donatedAt,
    ]);
    $account = Account::factory()->make(['username' => $publicUsername ?? 'HiddenDonor']);
    $account->setRelation('minecraftAccount', $account->newCollection());

    return $donation->setRelation('account', $account)->setRelation('payment', null);
}

/**
 * Signs in to an account with a linked player, and gives the account layout an unread mail count.
 */
function signInToAccountPages(Application $app): Account
{
    signIn(['created_at' => '2024-03-02T09:00:00Z', 'is_totp_enabled' => true]);
    $app->instance(CountUnreadAccountMail::class, new class extends CountUnreadAccountMail
    {
        public function execute(Account $account): int
        {
            return 3;
        }
    });

    return Auth::user()->setRelation('minecraftAccount', MinecraftPlayer::factory()->makeMany([
        ['id' => 1, 'uuid' => playerUuid(1), 'alias' => 'VisualTester', 'last_seen_at' => '2026-01-14T12:00:00Z'],
        ['id' => 2, 'uuid' => playerUuid(2), 'alias' => null, 'last_seen_at' => null],
    ]));
}

function playerUuid(int $number): string
{
    return str_pad((string) $number, 32, '0', STR_PAD_LEFT);
}

/**
 * The player details that the vote page and the leaderboards show.
 *
 * @return array{name: string, uuid: string|null, avatar_url: string|null, profile_url: string|null}
 */
function presentedPlayer(int $number, string $name): array
{
    return [
        'name' => $name,
        'uuid' => playerUuid($number),
        'avatar_url' => 'https://minotar.net/helm/'.playerUuid($number).'/64',
        'profile_url' => route(RoutesWebFront::FRONT_PROFILE_SHOW, playerUuid($number)),
    ];
}

/** The player of a vote whose name no longer belongs to anyone. */
function unknownPlayer(): array
{
    return ['name' => 'Unknown player', 'uuid' => null, 'avatar_url' => null, 'profile_url' => null];
}

function recentPlayer(int $number, string $alias, string $lastSessionStartedAt, bool $isOnline, ?string $role): MinecraftPlayer
{
    $account = $role === null ? null : Account::factory()->make();
    $account?->setRelation('roles', $account->newCollection([Role::factory()->make(['alias' => $role])]));

    return MinecraftPlayer::factory()
        ->make(['uuid' => playerUuid($number), 'alias' => $alias])
        ->forceFill(['is_online' => $isOnline])
        ->setRelation('latestSession', new MinecraftPlayerSession(['starts_at' => $lastSessionStartedAt]))
        ->setRelation('account', $account);
}

/** @var array<string, Closure(Application): string> $pages */
$pages = [
    'login' => fn (Application $app) => sendRequest($app, $origin.'/auth/login'),
    'login-errors' => function (Application $app) use ($origin) {
        sendRequest($app, $origin.'/auth/login', 'POST', expectedStatus: 302);

        return sendRequest($app, $origin.'/auth/login');
    },
    'register' => fn (Application $app) => sendRequest($app, $origin.'/auth/register'),
    'register-errors' => function (Application $app) use ($origin) {
        sendRequest($app, $origin.'/auth/register', 'POST', ['email' => 'not-an-email'], expectedStatus: 302);

        return sendRequest($app, $origin.'/auth/register');
    },
    'verify-email' => function (Application $app) use ($origin) {
        signIn(['activated' => false]);

        return sendRequest($app, $origin.'/auth/activate');
    },
    'password-reset-request' => fn (Application $app) => sendRequest($app, $origin.'/auth/password-reset'),
    'password-reset-new-password' => fn (Application $app) => renderView(
        $app,
        $origin,
        'front.pages.auth.password-reset.set-password',
        ['passwordToken' => 'visual-test-token'],
    ),
    'mfa-challenge' => function (Application $app) use ($origin) {
        signInAwaitingMfa();

        return sendRequest($app, $origin.'/auth/mfa');
    },
    'mfa-recovery' => function (Application $app) use ($origin) {
        signInAwaitingMfa();

        return sendRequest($app, $origin.'/auth/mfa/recover');
    },
    'confirm-password' => function (Application $app) use ($origin) {
        signIn();

        return sendRequest($app, $origin.'/auth/confirm');
    },
    'donate' => function (Application $app) use ($origin) {
        signIn();
        return renderView($app, $origin, 'front.pages.donate.donate', [
            'target_funding' => 1000,
            'recent_donations' => collect([
                recentDonation('GenerousBuilder', 1500, '2026-01-13T12:00:00Z'),
                recentDonation(null, 400, '2026-01-08T12:00:00Z'),
            ]),
        ]);
    },
    'home' => function (Application $app) use ($origin) {
        return renderView($app, $origin, 'front.pages.home.index', [
            'recentPlayers' => collect([
                recentPlayer(1, 'OnlineBuilder', '2026-01-15T11:30:00Z', isOnline: true, role: 'Architect'),
                recentPlayer(2, 'Newcomer', '2026-01-14T12:00:00Z', isOnline: false, role: null),
            ]),
            'instagramFeedConfigured' => true,
            'instagramImages' => [
                [
                    'permalink' => 'https://www.instagram.com/p/visual-test-1',
                    'images' => [
                        ['imageKey' => str_repeat('a', 64), 'altText' => 'A castle'],
                        ['imageKey' => str_repeat('b', 64), 'altText' => 'The castle at night'],
                    ],
                ],
                [
                    'permalink' => 'https://www.instagram.com/p/visual-test-2',
                    'images' => [['imageKey' => str_repeat('c', 64), 'altText' => 'A harbour']],
                ],
            ],
        ]);
    },
    'bans' => function (Application $app) use ($origin) {
        $ban = fn (int $id, string $name, ?string $uuid, ?string $reason, ?string $createdAt): array => [
            'id' => $id,
            'name' => $name,
            'uuid' => $uuid,
            'avatar_url' => $uuid === null ? null : "https://minotar.net/helm/{$uuid}/16",
            'reason' => $reason,
            'created_at' => $createdAt,
            'appeal_url' => '#',
            'details_url' => '#',
        ];

        return renderView($app, $origin, 'front.pages.bans.index', [
            'query' => '',
            'bans' => new LengthAwarePaginator([
                $ban(1, 'GriefingPlayer', playerUuid(1), 'Griefed the town hall, then came back on a second account to do the same to the harbour', '2026-01-13T18:30:00Z'),
                $ban(2, 'NeverJoined', null, null, null),
            ], total: 4, perPage: 2, currentPage: 1),
        ]);
    },
    'vote' => function (Application $app) use ($origin) {
        $entries = collect([
            ['rank' => 1, 'vote_count' => 1204, 'player' => presentedPlayer(1, 'FirstVoter')],
            ['rank' => 2, 'vote_count' => 87, 'player' => presentedPlayer(2, 'SecondVoter')],
            ['rank' => 3, 'vote_count' => 1, 'player' => unknownPlayer()],
            ['rank' => 4, 'vote_count' => 1, 'player' => presentedPlayer(4, 'FourthVoter')],
        ]);

        return renderView($app, $origin, 'front.pages.vote', [
            'voteSites' => [
                ['name' => 'First Server List', 'url' => '#', 'cooldown_hours' => 24],
                ['name' => 'Second Server List', 'url' => '#', 'cooldown_hours' => 8],
            ],
            'recentVotes' => collect([
                ['player' => presentedPlayer(1, 'FirstVoter'), 'service_name' => 'First Server List', 'voted_at' => Carbon::parse('2026-01-15T11:00:00Z')],
                ['player' => unknownPlayer(), 'service_name' => 'Second Server List', 'voted_at' => Carbon::parse('2026-01-14T11:00:00Z')],
            ]),
            'monthlyLeaderboard' => $entries,
            'allTimeLeaderboard' => collect(),
            'monthlyPodium' => $entries->take(3),
            'monthlyVoteTotal' => 1293,
            'monthName' => 'January',
            'pastMonthChampions' => collect([
                ['month' => 'December 2025', 'champions' => $entries->take(3)],
                ['month' => 'November 2025', 'champions' => collect()],
            ]),
            'monthEndsAt' => Carbon::parse('2026-01-31T23:59:59Z'),
            'monthTimeRemaining' => '16 days, 11 hours, 59 minutes',
            'monthClock' => ['days' => '16', 'hours' => '11', 'minutes' => '59', 'seconds' => '59'],
            'viewerStandings' => collect([[
                'player' => presentedPlayer(4, 'FourthVoter'),
                'monthly' => ['rank' => 4, 'vote_count' => 1],
                'all_time' => ['rank' => null, 'vote_count' => 0],
            ]]),
        ]);
    },
    'leaderboard' => function (Application $app) use ($origin) {
        $entry = fn (int $rank, string $name, string $hours): array => [
            'rank' => $rank,
            'player_id' => $rank,
            'value' => 0,
            'formatted_value' => $hours,
            'unit_label' => 'hours',
            'afk_time' => '12 hours',
            'active_time' => '80 hours',
            'player' => presentedPlayer($rank, $name),
        ];
        $summaryItem = fn (string $label, string $value, ?string $unit = null, ?int $percent = null): array => [
            'label' => $label,
            'formatted_value' => $value,
            'unit_label' => $unit,
            'percent' => $percent,
        ];

        return renderView($app, $origin, 'front.pages.leaderboard', [
            'stat' => LeaderboardStat::PLAYTIME,
            'period' => LeaderboardPeriod::ALL_TIME,
            'stats' => LeaderboardStat::cases(),
            'periods' => LeaderboardPeriod::cases(),
            'leaderboard' => collect([
                $entry(1, 'FirstPlayer', '2,340'),
                $entry(2, 'SecondPlayer', '1,020'),
                $entry(3, 'ThirdPlayer', '760'),
                $entry(4, 'FourthPlayer', '92'),
            ]),
            'showsAfkTime' => true,
            'summary' => [
                $summaryItem('Combined total', '4,212', 'hours'),
                $summaryItem('Top 10 share', '64%', percent: 64),
            ],
        ]);
    },
    'profile' => function (Application $app) use ($origin) {
        $firstDay = Carbon::today()->subDays(364);
        $activeDates = collect(range(0, 360, 5))->map(fn (int $daysAgo): string => Carbon::today()->subDays($daysAgo)->toDateString());
        $gameModes = [
            ['key' => 'survival', 'label' => 'Survival', 'seconds' => 1_800_000, 'percent' => 62.5],
            ['key' => 'creative', 'label' => 'Creative', 'seconds' => 900_000, 'percent' => 31.3],
            ['key' => 'adventure', 'label' => 'Adventure', 'seconds' => 0, 'percent' => 0.0],
            ['key' => 'spectator', 'label' => 'Spectator', 'seconds' => 180_000, 'percent' => 6.3],
        ];
        $weekday = fn (string $label, int $percentOfMax): array => [
            'label' => $label,
            'shortLabel' => substr($label, 0, 3),
            'seconds' => $percentOfMax * 1000,
            'percentOfMax' => (float) $percentOfMax,
        ];
        $player = MinecraftPlayer::factory()->make([
            'uuid' => playerUuid(1),
            'alias' => 'VisualTester',
            'nickname' => 'Tester',
            'sessions' => 640,
            'play_time' => 2_880_000,
            'afk_time' => 360_000,
            'deaths' => 42,
            'mob_kills' => 1300,
            'player_kills' => 7,
            'blocks_placed' => 1_204_000,
            'blocks_destroyed' => 803_000,
            'blocks_travelled' => 5_400_000,
            'last_connected_at' => '2026-01-14T12:00:00Z',
        ]);

        return renderView($app, $origin, 'front.pages.profile', [
            'player' => $player,
            'roles' => collect([Role::factory()->make(['alias' => 'Architect']), Role::factory()->make(['alias' => 'Donator'])]),
            'badges' => collect([
                Badge::factory()->make(['display_name' => 'Founding Member', 'unicode_icon' => '★']),
                Badge::factory()->make(['display_name' => 'Winner of the Winter Build Competition', 'unicode_icon' => '♛']),
            ]),
            'activityWeeks' => $app->make(PlayerActivityCalendar::class)->weeks($firstDay, Carbon::today(), $activeDates),
            'activeDayCount' => $activeDates->count(),
            'accountAgeInDays' => 1000,
            'accountAgeCreatedAt' => Carbon::parse('2023-04-21T12:00:00Z'),
            'playTimeSeconds' => (int) $player->play_time,
            'playerStats' => $app->make(PlayerProfileSummary::class)->stats($player, $gameModes),
            'gameModeBreakdown' => $gameModes,
            'gameModeTotalSeconds' => array_sum(array_column($gameModes, 'seconds')),
            'weekdayPlayTime' => [
                $weekday('Monday', 20), $weekday('Tuesday', 1), $weekday('Wednesday', 0), $weekday('Thursday', 45),
                $weekday('Friday', 60), $weekday('Saturday', 100), $weekday('Sunday', 80),
            ],
            'worldPlayTime' => [
                ['label' => 'Creative', 'isOther' => false, 'seconds' => 1_800_000, 'percent' => 66.2, 'percentOfMax' => 100.0],
                ['label' => 'Survival', 'isOther' => false, 'seconds' => 900_000, 'percent' => 33.1, 'percentOfMax' => 50.0],
                ['label' => 'Other worlds', 'isOther' => true, 'seconds' => 18_000, 'percent' => 0.7, 'percentOfMax' => 1.0],
            ],
        ]);
    },
    'player-report' => fn (Application $app) => sendRequest($app, $origin.'/player-report'),
    'account-overview' => function (Application $app) use ($origin) {
        $account = signInToAccountPages($app);
        $account->setRelation('discordAccount', new ExternalAccount(['username' => 'visual.tester']));
        $perk = DonationPerk::factory()->make(['expires_at' => '2026-06-01T00:00:00Z']);
        $perk->setRelation('donationTier', DonationTier::factory()->make(['name' => 'iron']));

        return renderView($app, $origin, 'front.pages.account.profile', [
            'account' => $account,
            'activeDonationPerk' => $perk,
        ], RoutesWebFront::FRONT_ACCOUNT_PROFILE);
    },
    'account-social' => function (Application $app) use ($origin) {
        signInToAccountPages($app);
        $entry = fn (string $name, ?string $uuid): array => [
            'id' => 1,
            'data' => new SocialAccountData(
                name: $name,
                uuids: $uuid === null ? [] : [$uuid],
                since: Carbon::parse('2026-01-13T12:00:00Z'),
            ),
        ];

        return renderView($app, $origin, 'front.pages.account.settings.social', [
            'incomingRequests' => collect([$entry('NewFriend', playerUuid(1))]),
            'friends' => collect([$entry('OldFriend', playerUuid(2)), $entry('FriendWithoutPlayer', null)]),
            'outgoingRequests' => collect(),
            'blocks' => collect(),
        ], RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL);
    },
    'account-backup-code' => function (Application $app) use ($origin) {
        signInToAccountPages($app);

        return renderView($app, $origin, 'front.pages.account.settings.mfa-backup-refresh-new-code', [
            'backupCode' => 'visual-test-backup-code',
        ], RoutesWebFront::FRONT_ACCOUNT_SETTINGS_MFA);
    },
    'not-found' => fn (Application $app) => sendRequest($app, $origin.'/visual-test-missing-page', expectedStatus: 404),
];

$pagesDirectory = $publicDirectory.'/pages';
if (! is_dir($pagesDirectory)) {
    mkdir($pagesDirectory, recursive: true);
}

foreach ($pages as $name => $render) {
    try {
        $html = $render(bootApplication($publicDirectory, $origin, $now));
    } catch (Throwable $exception) {
        // Laravel's own handler would report this but exit successfully, and the tests would use stale pages
        fwrite(STDERR, "Could not render the [{$name}] page: {$exception}".PHP_EOL);
        exit(1);
    }

    file_put_contents("{$pagesDirectory}/{$name}.html", $html);
}
