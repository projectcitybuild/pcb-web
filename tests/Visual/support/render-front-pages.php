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
use App\Http\Middleware\MfaAuthenticated;
use App\Models\Account;
use App\Models\Donation;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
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
 */
function renderView(Application $app, string $origin, string $view, array $data): string
{
    Route::middleware('web')->get('visual-test-view', fn () => view($view, $data));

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
        Cache::forever(GetAnnualDonationStats::CACHE_KEY, new AnnualDonations(
            fundingGoalAmount: 1000,
            remainingAmountToReachGoal: 600,
            amountRaisedThisYear: 400,
            donationCountThisYear: 2,
        ));

        return renderView($app, $origin, 'front.pages.donate.donate', [
            'target_funding' => 1000,
            'recent_donations' => collect([
                recentDonation('GenerousBuilder', 1500, '2026-01-13T12:00:00Z'),
                recentDonation(null, 400, '2026-01-08T12:00:00Z'),
            ]),
        ]);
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
