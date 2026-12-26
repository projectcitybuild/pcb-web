<?php

use App\Core\Data\NotificationChannel;
use App\Domains\Captcha\Validator\CaptchaValidator;
use App\Domains\MinecraftBanAppeals\Data\BanAppealStatus;
use App\Domains\MinecraftBanAppeals\Notifications\BanAppealConfirmationNotification;
use App\Http\Routes\RoutesWebAdmin;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\BanAppeal;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Notification;

function fakeBanAppealCaptcha(bool $passes = true): void
{
    app()->instance(CaptchaValidator::class, new class($passes) implements CaptchaValidator
    {
        public function __construct(private readonly bool $passes) {}

        public function passed(?string $token, string $ip): bool
        {
            return $this->passes;
        }
    });
}

/**
 * @return array<string, mixed>
 */
function validBanAppealPayload(array $overrides = []): array
{
    return [
        'captcha-response' => 'valid-token',
        'minecraft_uuid' => '069a79f4-44e9-4726-a5be-fca90e38aaf5',
        'date_of_ban' => '2025-01-01 10:00:00',
        'email' => 'appellant@example.com',
        'ban_reason' => 'Griefing spawn',
        'unban_reason' => 'It was my friend on my account',
        'details' => '',
        ...$overrides,
    ];
}

it('renders an empty appeal form', function () {
    $this->get(route(RoutesWebFront::FRONT_APPEAL_FORM))
        ->assertOk()
        ->assertSeeText('Submit Your Appeal')
        ->assertDontSeeText('Selected Ban')
        ->assertDontSee('name="ban_id"', false);
});

it('renders the appeal form prefilled with the selected ban', function (RoutesWebFront $route) {
    $player = MinecraftPlayer::factory()->create([
        'alias' => 'BannedAlias',
        'uuid' => '069a79f444e94726a5befca90e38aaf5',
    ]);
    $ban = GamePlayerBan::factory()->bannedPlayer($player)->create(['reason' => 'Prefilled reason']);

    $this->get(route($route, $ban))
        ->assertOk()
        ->assertSeeText('Selected Ban')
        ->assertSeeText('BannedAlias')
        ->assertSee('name="ban_id" type="hidden" value="'.$ban->id.'"', false)
        ->assertSeeText('Prefilled reason');
})->with([
    'appeal form route' => [RoutesWebFront::FRONT_APPEAL_FORM_PREFILLED],
    'ban details appeal route' => [RoutesWebFront::FRONT_APPEAL_CREATE],
]);

it('returns not found when prefilling an unknown ban', function () {
    $this->get(route(RoutesWebFront::FRONT_APPEAL_FORM_PREFILLED, 999999))
        ->assertNotFound();
});

it('requires every appeal field', function () {
    Notification::fake();

    $this->post(route(RoutesWebFront::FRONT_APPEAL_FORM_SUBMIT), [])
        ->assertSessionHasErrors([
            'captcha-response' => 'The captcha-response field is required.',
            'minecraft_uuid' => 'The minecraft uuid field is required.',
            'date_of_ban' => 'The date of ban field is required.',
            'email' => 'The email field is required.',
            'ban_reason' => 'The ban reason field is required.',
            'unban_reason' => 'The unban reason field is required.',
        ]);

    $this->assertDatabaseEmpty(BanAppeal::class);
    Notification::assertNothingSent();
});

it('rejects an invalid email address', function () {
    Notification::fake();
    fakeBanAppealCaptcha();

    $this->post(route(RoutesWebFront::FRONT_APPEAL_FORM_SUBMIT), validBanAppealPayload(['email' => 'not-an-email']))
        ->assertSessionHasErrors(['email' => 'The email must be a valid email address.']);

    $this->assertDatabaseEmpty(BanAppeal::class);
});

it('rejects a failed captcha', function () {
    Notification::fake();
    fakeBanAppealCaptcha(passes: false);

    $this->post(route(RoutesWebFront::FRONT_APPEAL_FORM_SUBMIT), validBanAppealPayload())
        ->assertSessionHasErrors(['captcha-response' => 'Captcha failed. Please try again']);

    $this->assertDatabaseEmpty(BanAppeal::class);
    Notification::assertNothingSent();
});

it('forbids submissions that fill the honeypot field', function () {
    Notification::fake();
    fakeBanAppealCaptcha();

    $this->post(route(RoutesWebFront::FRONT_APPEAL_FORM_SUBMIT), validBanAppealPayload(['details' => 'bot text']))
        ->assertForbidden();

    $this->assertDatabaseEmpty(BanAppeal::class);
    Notification::assertNothingSent();
});

it('creates a guest appeal and redirects to a signed status link', function () {
    Notification::fake();
    fakeBanAppealCaptcha();

    $response = $this->post(route(RoutesWebFront::FRONT_APPEAL_FORM_SUBMIT), validBanAppealPayload());

    $banAppeal = BanAppeal::sole();
    expect($banAppeal)
        ->game_ban_id->toBeNull()
        ->account_id->toBeNull()
        ->email->toBe('appellant@example.com')
        ->minecraft_uuid->toBe('069a79f4-44e9-4726-a5be-fca90e38aaf5')
        ->date_of_ban->toBe('2025-01-01 10:00:00')
        ->ban_reason->toBe('Griefing spawn')
        ->unban_reason->toBe('It was my friend on my account')
        ->status->toBe(BanAppealStatus::PENDING);

    $statusLink = $response->assertRedirect()->headers->get('Location');
    expect($statusLink)->toStartWith(route(RoutesWebFront::FRONT_APPEAL_SHOW, $banAppeal).'?');
    $this->get($statusLink)
        ->assertOk()
        ->assertSeeText('It was my friend on my account');

    Notification::assertSentTo(
        $banAppeal,
        BanAppealConfirmationNotification::class,
        function (BanAppealConfirmationNotification $notification, array $channels) use ($banAppeal, $statusLink): bool {
            $discordMessage = $notification->toDiscord($banAppeal);
            $embed = $discordMessage->embeds[0];

            return $channels === [NotificationChannel::MAIL->value, NotificationChannel::DISCORD->value]
                && $notification->toMail($banAppeal)->actionUrl === $statusLink
                && $discordMessage->threadName === 'Guest (a********@example.com)'
                && $embed->url === route(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW, $banAppeal)
                && $embed->author->name === 'No Alias'
                && $embed->fields[0]->value === 'No Alias'
                && $embed->fields[1]->value === '-';
        },
    );
});

it('links the appeal to the selected ban and the signed-in account', function () {
    Notification::fake();
    fakeBanAppealCaptcha();
    $account = Account::factory()->create();
    $ban = GamePlayerBan::factory()
        ->bannedPlayer(MinecraftPlayer::factory()->create(['alias' => 'BannedAlias']))
        ->bannedBy(MinecraftPlayer::factory()->create(['alias' => 'BanningStaff']))
        ->create(['reason' => 'Xray']);

    $this->actingAs($account)
        ->post(route(RoutesWebFront::FRONT_APPEAL_SUBMIT, $ban), validBanAppealPayload(['ban_id' => $ban->id]))
        ->assertRedirect();

    $banAppeal = BanAppeal::sole();
    expect($banAppeal)
        ->game_ban_id->toBe($ban->id)
        ->account_id->toBe($account->id);

    Notification::assertSentTo(
        $banAppeal,
        BanAppealConfirmationNotification::class,
        function (BanAppealConfirmationNotification $notification) use ($banAppeal): bool {
            $discordMessage = $notification->toDiscord($banAppeal);
            $embed = $discordMessage->embeds[0];

            return $discordMessage->threadName === 'BannedAlias'
                && $embed->author->name === 'BannedAlias'
                && $embed->fields[0]->value === 'BanningStaff'
                && $embed->fields[1]->value === 'Xray';
        },
    );
});

it('ignores a ban id that does not exist', function () {
    Notification::fake();
    fakeBanAppealCaptcha();

    $this->post(route(RoutesWebFront::FRONT_APPEAL_FORM_SUBMIT), validBanAppealPayload(['ban_id' => 999999]))
        ->assertRedirect();

    expect(BanAppeal::sole()->game_ban_id)->toBeNull();
});

it('routes the confirmation to the appellant email and the ban appeal Discord webhook', function () {
    config(['discord.webhook_ban_appeal_channel' => 'https://example.test/ban-appeal-webhook']);
    $banAppeal = BanAppeal::factory()->create(['email' => 'appellant@example.com']);

    expect($banAppeal->routeNotificationFor(NotificationChannel::MAIL->value))->toBe('appellant@example.com')
        ->and($banAppeal->routeNotificationFor(NotificationChannel::DISCORD->value))->toBe('https://example.test/ban-appeal-webhook');
});
