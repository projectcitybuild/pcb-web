<?php

use Admin9\OidcServer\Contracts\AtomicStateStore;
use Admin9\OidcServer\Http\Middleware\EnforceAuthorizationPolicy;
use App\Http\Middleware\OidcSharedState;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\OAuthClient;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\ClientRepository;

const WIKI_CALLBACK = 'https://wiki.example.test/callback';

beforeEach(function () {
    // The real store needs Redis
    $this->app->instance(AtomicStateStore::class, new class implements AtomicStateStore
    {
        /** @var array<string, string> */
        private array $values = [];

        public function create(string $key, string $value, int $seconds): bool
        {
            if (isset($this->values[$key])) {
                return false;
            }
            $this->values[$key] = $value;

            return true;
        }

        public function read(string $key): ?string
        {
            return $this->values[$key] ?? null;
        }

        public function replace(string $key, string $expected, string $value, int $seconds): bool
        {
            if ($this->read($key) !== $expected) {
                return false;
            }
            $this->values[$key] = $value;

            return true;
        }
    });
    $this->withoutMiddleware([OidcSharedState::class, EnforceAuthorizationPolicy::class]);

    $account = Account::factory()->passwordHashed('secret')->create();
    $this->post(route(RoutesWebFront::FRONT_LOGIN_SUBMIT), ['email' => $account->email, 'password' => 'secret']);
    $this->assertAuthenticatedAs($account);
});

function requestWikiLogin(bool $isTrusted, array $parameters = []): TestResponse
{
    $client = app(ClientRepository::class)->createAuthorizationCodeGrantClient('Wiki', [WIKI_CALLBACK]);
    OAuthClient::query()->whereKey($client->getKey())->update(['is_trusted' => $isTrusted]);

    return test()->get('/oauth/authorize?'.http_build_query([
        'client_id' => $client->getKey(),
        'redirect_uri' => WIKI_CALLBACK,
        'response_type' => 'code',
        'scope' => 'openid profile email',
        'state' => 'wiki-state',
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', str_repeat('v', 64), true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
        ...$parameters,
    ]));
}

it('logs in to a trusted service without asking for approval', function (array $parameters) {
    $location = requestWikiLogin(isTrusted: true, parameters: $parameters)
        ->assertRedirect()
        ->headers->get('Location');

    parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
    expect($location)->toStartWith(WIKI_CALLBACK)
        ->and($query['state'])->toBe('wiki-state')
        ->and($query['code'])->not->toBeEmpty();
})->with([
    'normal login' => [[]],
    'silent login' => [['prompt' => 'none']],
]);

it('asks for approval when the service is not trusted', function () {
    requestWikiLogin(isTrusted: false)
        ->assertOk()
        ->assertSee('Wiki');
});

it('still asks for approval when a trusted service requests it', function () {
    requestWikiLogin(isTrusted: true, parameters: ['prompt' => 'consent'])
        ->assertOk()
        ->assertSee('Wiki');
});
