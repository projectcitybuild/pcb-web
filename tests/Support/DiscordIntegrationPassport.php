<?php

namespace Tests\Support;

use App\Http\Middleware\OidcSharedState;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use RuntimeException;

/**
 * Provides an isolated in-memory Passport store for exercising machine-client (client credentials) API routes.
 */
trait DiscordIntegrationPassport
{
    protected function setUpDiscordIntegrationPassport(): void
    {
        config([
            'database.connections.discord_passport_testing' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
            'passport.connection' => 'discord_passport_testing',
        ]);

        DB::purge('discord_passport_testing');

        Schema::connection('discord_passport_testing')->create('oauth_clients', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('name', 191);
            $table->string('secret', 100)->nullable();
            $table->string('provider', 191)->nullable();
            $table->text('redirect');
            $table->boolean('personal_access_client')->default(false);
            $table->boolean('password_client')->default(false);
            $table->boolean('revoked')->default(false);
            $table->boolean('is_trusted')->default(false);
            $table->timestamps();
        });

        Schema::connection('discord_passport_testing')->create('oauth_access_tokens', function (Blueprint $table): void {
            $table->string('id', 100)->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('client_id');
            $table->string('name', 191)->nullable();
            $table->text('scopes')->nullable();
            $table->boolean('revoked')->default(false);
            $table->timestamps();
            $table->dateTime('expires_at')->nullable();
        });

        Passport::clientCredentialsTokensExpireIn(now()->addMinutes(30));
    }

    protected function createDiscordIntegrationClient(string $name): Client
    {
        return app(ClientRepository::class)->createClientCredentialsGrantClient($name);
    }

    protected function issueDiscordIntegrationToken(Client $client, string $scope): string
    {
        $this->withoutMiddleware(OidcSharedState::class);

        $token = $this->postJson('/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $client->getKey(),
            'client_secret' => $client->plainSecret,
            'scope' => $scope,
        ])->assertOk()->json('access_token');

        if (! is_string($token)) {
            throw new RuntimeException('Passport did not issue an access token.');
        }

        return $token;
    }
}
