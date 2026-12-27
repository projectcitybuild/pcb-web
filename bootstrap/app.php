<?php

use App\Core\Data\Exceptions\BaseHttpException;
use App\Core\Data\Exceptions\ConflictException;
use App\Core\Data\Exceptions\InvalidInputException;
use App\Core\Data\Exceptions\UnavailableException;
use App\Domains\ReviewDiscussions\Exceptions\ThreadLocationMismatchException;
use App\Http\Middleware\ActiveMfaSession;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LimitLockWait;
use App\Http\Middleware\MfaAuthenticated;
use App\Http\Middleware\NotActivated;
use App\Http\Middleware\PreventChangesToDeletedAccount;
use App\Http\Middleware\PreventRequestForgery;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\RequireActivation;
use App\Http\Middleware\RequireMfaEnabled;
use App\Http\Middleware\RequirePassword;
use App\Http\Middleware\RequireServerToken;
use App\Http\Middleware\SignOutDeletedAccount;
use App\Http\Routes\RoutesWebFront;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use League\OAuth2\Server\Exception\OAuthServerException;
use Sentry\Laravel\Integration;
use Stripe\Exception\OAuth\UnsupportedGrantTypeException;
use Symfony\Component\Console\Exception\CommandNotFoundException;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Exception\RuntimeException as ConsoleRuntimeException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: [
            __DIR__.'/../routes/web/public.php',
            __DIR__.'/../routes/web/auth.php',
            __DIR__.'/../routes/web/account.php',
            __DIR__.'/../routes/web/admin.php',
            __DIR__.'/../routes/web/redirects.php',
        ],
        api: [
            __DIR__.'/../routes/api.php',
        ],
        health: '/up',
        apiPrefix: '', // Removes /api prefix
    )
    ->withCommands()
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->replace(
            search: TrustProxies::class,
            replace: App\Http\Middleware\TrustProxies::class,
        );
        // Changing or resetting a password signs out every other device
        $middleware->authenticateSessions();
        $middleware->web(append: [
            PreventRequestForgery::class,
            SignOutDeletedAccount::class,
            HandleInertiaRequests::class,
        ]);
        $middleware->redirectGuestsTo(
            fn (Request $request) => route(RoutesWebFront::FRONT_LOGIN),
        );
        $middleware->alias([
            'active-mfa' => ActiveMfaSession::class,
            'activated' => RequireActivation::class,
            'auth' => Authenticate::class,
            'guest' => RedirectIfAuthenticated::class,
            'limit-lock-wait' => LimitLockWait::class,
            'mfa' => MfaAuthenticated::class,
            'not-activated' => NotActivated::class,
            'password.confirm' => RequirePassword::class,
            'require-mfa' => RequireMfaEnabled::class,
            'require-server-token' => RequireServerToken::class,
            'deleted-account.read-only' => PreventChangesToDeletedAccount::class,
        ]);
        // A request without a valid token must not learn if a record exists, or use up the rate limit of a player
        $middleware->prependToPriorityList(before: ThrottleRequests::class, prepend: RequireServerToken::class);
        // Spaces around the text of a cosmetic are part of it, such as the space before the name of the player
        $middleware->trimStrings(except: ['settings.before', 'settings.after', 'settings.prefix', 'settings.suffix']);
        // Stripe webhooks need to bypass Laravel's CSRF protection
        // https://laravel.com/docs/12.x/billing#handling-stripe-webhooks
        $middleware->validateCsrfTokens(except: [
            'stripe/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontReport([
            AuthenticationException::class,
            AuthorizationException::class,
            HttpException::class,
            ModelNotFoundException::class,
            TokenMismatchException::class,
            ValidationException::class,
            UnsupportedGrantTypeException::class,
            OAuthServerException::class,

            // Mistyped artisan commands, arguments and options
            CommandNotFoundException::class,
            InvalidOptionException::class,
            ConsoleRuntimeException::class,
        ]);
        // Domain code does not know about HTTP, so its exceptions become responses here
        $exceptions->map(fn (ConflictException $e) => new ConflictHttpException($e->getMessage(), $e));
        $exceptions->map(fn (UnavailableException $e) => new ServiceUnavailableHttpException(null, $e->getMessage(), $e));
        $exceptions->map(fn (ThreadLocationMismatchException $e) => new UnprocessableEntityHttpException($e->getMessage(), $e));
        $exceptions->map(fn (InvalidInputException $e) => ValidationException::withMessages($e->errors()));
        $exceptions->render(function (BaseHttpException $e, Request $request) {
            // Convert all exceptions to a consistent JSON format
            $apiUrl = (string) config('app.api_url');
            $apiHost = parse_url($apiUrl, PHP_URL_HOST)
                ?: parse_url("//{$apiUrl}", PHP_URL_HOST);

            if ($apiHost !== null && $request->getHost() === $apiHost && $request->is('v3/*')) {
                return response()->json(
                    data: [
                        'error' => [
                            'id' => $e->getId(),
                            'title' => '',  /** @deprecated */
                            'detail' => $e->getMessage(),
                            'status' => $e->getStatusCode(),
                        ],
                    ],
                    status: $e->getStatusCode(),
                );
            }
        });
        Integration::handles($exceptions);
    })->create();
