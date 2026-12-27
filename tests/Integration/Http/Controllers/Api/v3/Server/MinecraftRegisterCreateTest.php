<?php

use App\Core\Data\NotificationChannel;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftRegistration\Notifications\MinecraftRegistrationCodeNotification;
use App\Models\MinecraftRegistration;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->validBody = [
        'uuid' => '069a79f444e94726a5befca90e38aaf5',
        'alias' => 'alias',
        'email' => 'foo@bar.baz',
    ];
});

afterEach(function () {
    Str::createRandomStringsNormally();
});

it('rejects requests without a server token', function () {
    Notification::fake();

    $this->postJson('http://api.localhost/v3/server/register', $this->validBody)
        ->assertUnauthorized();

    $this->assertDatabaseCount(MinecraftRegistration::tableName(), 0);
    Notification::assertNothingSent();
});

describe('validation errors', function () {
    it('requires an email, alias and uuid', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/register', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email' => 'The email field is required.',
                'alias' => 'The alias field is required.',
                'uuid' => 'The uuid field is required.',
            ]);

        $this->assertDatabaseCount(MinecraftRegistration::tableName(), 0);
    });

    it('rejects an invalid minecraft uuid', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/register', [
                ...$this->validBody,
                'uuid' => 'invalid_uuid',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['uuid' => 'invalid_uuid is not a valid Minecraft UUID']);
    });

    it('rejects an invalid email address', function () {
        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/register', [
                ...$this->validBody,
                'email' => 'invalid email',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The email must be a valid email address.']);
    });

    it('rejects an email address with accents', function () {
        Notification::fake();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/register', [
                ...$this->validBody,
                'email' => 'player@exámple.com',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The email must not contain accents or other special characters.']);

        Notification::assertNothingSent();
    });
});

it('creates a registration that expires in one hour and emails its code', function () {
    Notification::fake();
    Str::createRandomStringsUsing(fn (): string => 'abc123');
    $this->travelTo('2026-11-15 12:00:00');

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/register', $this->validBody)
        ->assertOk()
        ->assertExactJson([]);

    $this->assertDatabaseHas(MinecraftRegistration::tableName(), [
        'minecraft_uuid' => '069a79f444e94726a5befca90e38aaf5',
        'minecraft_alias' => 'alias',
        'email' => 'foo@bar.baz',
        'code' => 'ABC123',
        'expires_at' => '2026-11-15 13:00:00',
    ]);
    Notification::assertSentOnDemand(
        MinecraftRegistrationCodeNotification::class,
        function (MinecraftRegistrationCodeNotification $notification, array $channels, object $notifiable): bool {
            $mail = $notification->toMail($notifiable);

            return $notifiable->routes[NotificationChannel::MAIL->value] === 'foo@bar.baz'
                && in_array('# ABC123', $mail->introLines, true);
        },
    );

});

it('replaces earlier registrations for the same player only', function () {
    Notification::fake();
    $earlier = MinecraftRegistration::factory()->create(['minecraft_uuid' => new MinecraftUUID('069a79f444e94726a5befca90e38aaf5')]);
    $otherPlayers = MinecraftRegistration::factory()->create(['minecraft_uuid' => new MinecraftUUID('853c80ef3c3749fdaa49938b674adae6')]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/register', $this->validBody)
        ->assertOk();

    $this->assertModelMissing($earlier);
    $this->assertModelExists($otherPlayers);
    $this->assertDatabaseCount(MinecraftRegistration::tableName(), 2);
});

it('stores the trimmed uuid for any Minecraft UUID format', function (string $uuid) {
    Notification::fake();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/register', [...$this->validBody, 'uuid' => $uuid])
        ->assertOk();

    $this->assertDatabaseHas(MinecraftRegistration::tableName(), [
        'minecraft_uuid' => '069a79f444e94726a5befca90e38aaf5',
    ]);
})->with([
    'hyphenated' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
    'trimmed' => '069a79f444e94726a5befca90e38aaf5',
]);
