<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftPlayers\Events\MinecraftPlayerUpdated;
use App\Domains\MinecraftRegistration\Notifications\MinecraftRegistrationCompleteNotification;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftRegistration;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

function completeRegistration(MinecraftRegistration $registration, ?string $code = null): TestResponse
{
    return test()->withServerToken()
        ->postJson('http://api.localhost/v3/registrations/verify', [
            'uuid' => $registration->minecraft_uuid->trimmed(),
            'code' => $code ?? $registration->code,
        ]);
}

it('rejects requests without a server token', function () {
    $registration = MinecraftRegistration::factory()->create();

    $this->postJson('http://api.localhost/v3/registrations/verify', [
        'uuid' => $registration->minecraft_uuid->trimmed(),
        'code' => $registration->code,
    ])
        ->assertUnauthorized();

    $this->assertModelExists($registration);
    $this->assertDatabaseMissing(Account::tableName(), ['email' => $registration->email]);
});

describe('validation errors', function () {
    it('requires a uuid and code', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/registrations/verify', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'uuid' => 'The uuid field is required.',
                'code' => 'The code field is required.',
            ]);
    });

    it('rejects an invalid minecraft uuid', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/registrations/verify', [
                'uuid' => 'invalid_uuid',
                'code' => '123456',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['uuid' => 'invalid_uuid is not a valid Minecraft UUID']);
    });
});

describe('validity check', function () {
    it('returns not found when no registration matches the uuid', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/registrations/verify', [
                'uuid' => '069a79f444e94726a5befca90e38aaf5',
                'code' => '123456',
            ])
            ->assertNotFound();
    });

    it('returns not found without completing when the code belongs to the player but is wrong', function () {
        Notification::fake();
        $registration = MinecraftRegistration::factory()->create(['code' => '123456']);

        completeRegistration($registration, code: '654321')->assertNotFound();

        $this->assertModelExists($registration);
        $this->assertDatabaseMissing(Account::tableName(), ['email' => $registration->email]);
        Notification::assertNothingSent();
    });

    it('returns not found when the code belongs to a different player', function () {
        $registration = MinecraftRegistration::factory()->create(['code' => '123456']);
        $otherPlayersRegistration = MinecraftRegistration::factory()->create(['code' => '999999']);

        completeRegistration($registration, code: $otherPlayersRegistration->code)->assertNotFound();

        $this->assertModelExists($registration);
        $this->assertModelExists($otherPlayersRegistration);
    });

    it('returns gone without creating an account once the registration expires', function () {
        Notification::fake();
        $this->travelTo('2026-11-15 12:00:00');
        $registration = MinecraftRegistration::factory()->create(['expires_at' => '2026-11-15 12:00:00']);

        completeRegistration($registration)->assertGone();

        $this->assertModelExists($registration);
        $this->assertDatabaseMissing(Account::tableName(), ['email' => $registration->email]);
        Notification::assertNothingSent();
    });

    it('logs an expired registration attempt without the email or code', function () {
        Log::spy();
        $this->travelTo('2026-11-15 12:00:00');
        $registration = MinecraftRegistration::factory()->create([
            'email' => 'player@example.com',
            'code' => 'SECRET',
            'expires_at' => '2026-11-15 12:00:00',
        ]);

        completeRegistration($registration)->assertGone();

        Log::shouldHaveReceived('info')->once()->with(
            'Attempted to complete registration for Minecraft UUID, but registration already expired',
            [
                'registration_id' => $registration->id,
                'minecraft_uuid' => $registration->minecraft_uuid->trimmed(),
                'expired_at' => '2026-11-15T12:00:00+00:00',
            ],
        );
    });
});

describe('valid request', function () {
    it('creates an activated account and linked player, then deletes the registration', function () {
        Notification::fake();
        Event::fake([MinecraftPlayerUpdated::class]);
        $registration = MinecraftRegistration::factory()->create([
            'email' => 'builder@example.com',
            'minecraft_alias' => 'Builder',
        ]);

        completeRegistration($registration)
            ->assertOk()
            ->assertExactJson([]);

        $account = Account::whereEmail('builder@example.com')->sole();
        expect($account->activated)->toBeTrue()
            ->and($account->username)->toBe('Builder');
        $this->assertDatabaseHas(MinecraftPlayer::tableName(), [
            'uuid' => $registration->minecraft_uuid->trimmed(),
            'alias' => 'Builder',
            'account_id' => $account->id,
        ]);
        $this->assertModelMissing($registration);
    });

    it('activates an existing account with the same email address instead of creating one', function () {
        Notification::fake();
        Event::fake([MinecraftPlayerUpdated::class]);
        $registration = MinecraftRegistration::factory()->create();
        $existing = Account::factory()->unactivated()->create([
            'email' => $registration->email,
            'username' => 'foobar',
        ]);

        completeRegistration($registration)->assertOk();

        expect($existing->fresh()->activated)->toBeTrue()
            ->and($existing->fresh()->username)->toBe('foobar');
        $this->assertDatabaseCount(Account::tableName(), 1);
        $this->assertDatabaseHas(MinecraftPlayer::tableName(), [
            'uuid' => $registration->minecraft_uuid->trimmed(),
            'account_id' => $existing->id,
        ]);
    });

    it('replaces the password only when the email address was not verified before', function (bool $wasActivated, bool $passwordStillWorks) {
        Notification::fake();
        Event::fake([MinecraftPlayerUpdated::class]);
        $registration = MinecraftRegistration::factory()->create();
        $existing = Account::factory()->passwordHashed('chosen-at-sign-up')->create([
            'email' => $registration->email,
            'activated' => $wasActivated,
        ]);

        completeRegistration($registration)->assertOk();

        expect($existing->refresh()->activated)->toBeTrue()
            ->and(Hash::check('chosen-at-sign-up', $existing->password))->toBe($passwordStillWorks);
    })->with([
        'not verified' => [false, false],
        'verified' => [true, true],
    ]);

    it('links the player to an account whose email address has different capitals', function () {
        Notification::fake();
        Event::fake([MinecraftPlayerUpdated::class]);
        $registration = MinecraftRegistration::factory()->create(['email' => 'Player@Example.com']);
        $existing = Account::factory()->create(['email' => 'player@example.com']);

        completeRegistration($registration)->assertOk();

        expect(MinecraftPlayer::whereUuid($registration->minecraft_uuid)->sole()->account_id)->toBe($existing->id);
    });

    it('does not link the player to an account whose email address only looks similar', function () {
        Notification::fake();
        Event::fake([MinecraftPlayerUpdated::class]);
        $registration = MinecraftRegistration::factory()->create(['email' => 'player@exámple.com']);
        $similar = Account::factory()->create(['email' => 'player@example.com']);

        completeRegistration($registration)->assertOk();

        $linked = MinecraftPlayer::whereUuid($registration->minecraft_uuid)->sole()->account;
        expect($linked->id)->not->toBe($similar->id)
            ->and($linked->email)->toBe('player@exámple.com');
    });

    it('suffixes the username when the alias is already taken', function () {
        Notification::fake();
        Event::fake([MinecraftPlayerUpdated::class]);
        $registration = MinecraftRegistration::factory()->create([
            'minecraft_alias' => 'foobar',
        ]);
        Account::factory()->create(['username' => 'foobar']);
        Account::factory()->create(['username' => 'foobar_1']);
        Account::factory()->create(['username' => 'foobar_2']);

        completeRegistration($registration)->assertOk();

        expect(Account::whereEmail($registration->email)->sole()->username)->toBe('foobar_3');
    });

    it('links an existing player to the new account and updates its alias', function () {
        Notification::fake();
        Event::fake([MinecraftPlayerUpdated::class]);
        $registration = MinecraftRegistration::factory()->create(['minecraft_alias' => 'new_alias']);
        $player = MinecraftPlayer::factory()->create([
            'uuid' => $registration->minecraft_uuid->trimmed(),
            'alias' => 'old_alias',
            'account_id' => null,
        ]);

        completeRegistration($registration)->assertOk();

        $account = Account::whereEmail($registration->email)->sole();
        expect($player->fresh())
            ->alias->toBe('new_alias')
            ->account_id->toBe($account->id);
        $this->assertDatabaseCount(MinecraftPlayer::tableName(), 1);
    });

    it('accepts the hyphenated uuid format', function () {
        Notification::fake();
        Event::fake([MinecraftPlayerUpdated::class]);
        $registration = MinecraftRegistration::factory()->create([
            'minecraft_uuid' => new MinecraftUUID('069a79f444e94726a5befca90e38aaf5'),
        ]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/registrations/verify', [
                'uuid' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
                'code' => $registration->code,
            ])
            ->assertOk();

        $this->assertModelMissing($registration);
    });

    it('sends the welcome email to the account', function () {
        Notification::fake();
        Event::fake([MinecraftPlayerUpdated::class]);
        $registration = MinecraftRegistration::factory()->create();

        completeRegistration($registration)->assertOk();

        Notification::assertSentTo(
            Account::whereEmail($registration->email)->sole(),
            MinecraftRegistrationCompleteNotification::class,
        );
    });

    it('tells servers to re-sync the registered player', function () {
        Notification::fake();
        Event::fake([MinecraftPlayerUpdated::class]);
        $registration = MinecraftRegistration::factory()->create();

        completeRegistration($registration)->assertOk();

        Event::assertDispatched(
            MinecraftPlayerUpdated::class,
            fn (MinecraftPlayerUpdated $event): bool => $event->player->uuid === $registration->minecraft_uuid->trimmed(),
        );
    });
});
