<?php

use App\Console\Commands\LinkMailSendersByName;
use App\Domains\PlayerMail\Data\MailCategory;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMail;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

beforeEach(function () {
    Sleep::fake();
    Http::preventStrayRequests();
});

function mailWithoutSender(string $senderName, MailCategory $category = MailCategory::DIRECT): PlayerMail
{
    return PlayerMail::factory()->create([
        'sender_player_id' => null,
        'sender_name' => $senderName,
        'category' => $category,
    ]);
}

it('links mail to the player that has the sender name', function () {
    $player = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $mail = mailWithoutSender('Notch');
    $otherCaseMail = mailWithoutSender('notch');
    Http::fake(['mc-api.io/uuid/*' => Http::response(['uuid' => '069a79f4-44e9-4726-a5be-fca90e38aaf5'])]);

    $this->artisan(LinkMailSendersByName::class)->assertSuccessful();

    expect($mail->refresh()->sender_player_id)->toBe($player->id)
        ->and($otherCaseMail->refresh()->sender_player_id)->toBe($player->id);
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => in_array($request->url(), [
        'https://mc-api.io/uuid/Notch/java',
        'https://mc-api.io/uuid/notch/java',
    ], true));
});

it('leaves mail without a sender when the name or player cannot be found', function () {
    $unknownName = mailWithoutSender('NoSuchPlayer');
    $unknownPlayer = mailWithoutSender('NotOurPlayer');
    $invalidName = mailWithoutSender('Project City Build');
    Http::fake([
        'mc-api.io/uuid/NoSuchPlayer/java' => Http::response(['error' => true], 404),
        'mc-api.io/uuid/NotOurPlayer/java' => Http::response(['uuid' => '853c80ef-3c37-49fd-aa49-938b674adae6']),
    ]);

    $this->artisan(LinkMailSendersByName::class)->assertSuccessful();

    expect([$unknownName, $unknownPlayer, $invalidName])
        ->each(fn ($mail) => $mail->refresh()->sender_player_id->toBeNull());
    Http::assertSentCount(2);
});

it('leaves announcements without a sender unless asked to link them', function () {
    $player = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $announcement = mailWithoutSender('Notch', MailCategory::ANNOUNCEMENT);
    Http::fake(['mc-api.io/uuid/*' => Http::response(['uuid' => '069a79f444e94726a5befca90e38aaf5'])]);

    $this->artisan(LinkMailSendersByName::class)->assertSuccessful();
    expect($announcement->refresh()->sender_player_id)->toBeNull();
    Http::assertNothingSent();

    $this->artisan(LinkMailSendersByName::class, ['--include-announcements' => true])->assertSuccessful();
    expect($announcement->refresh()->sender_player_id)->toBe($player->id);
});

it('waits between requests and as long as mc-api.io asks when rate limited', function () {
    MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    MinecraftPlayer::factory()->create(['uuid' => '853c80ef3c3749fdaa49938b674adae6']);
    $first = mailWithoutSender('Alpha');
    $second = mailWithoutSender('Bravo');
    Http::fake([
        'mc-api.io/uuid/Alpha/java' => Http::response(['uuid' => '069a79f444e94726a5befca90e38aaf5']),
        'mc-api.io/uuid/Bravo/java' => Http::sequence()
            ->push(['error' => true], 429, ['Retry-After' => '7'])
            ->push(['uuid' => '853c80ef3c3749fdaa49938b674adae6']),
    ]);

    $this->artisan(LinkMailSendersByName::class, ['--delay' => 2000])->assertSuccessful();

    expect($first->refresh()->sender_player_id)->not->toBeNull()
        ->and($second->refresh()->sender_player_id)->not->toBeNull();
    Sleep::assertSequence([
        Sleep::usleep(2_000_000),
        Sleep::sleep(7),
    ]);
});

it('changes nothing in a dry run', function () {
    MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $mail = mailWithoutSender('Notch');
    Http::fake(['mc-api.io/uuid/*' => Http::response(['uuid' => '069a79f444e94726a5befca90e38aaf5'])]);

    $this->artisan(LinkMailSendersByName::class, ['--dry-run' => true])
        ->expectsOutputToContain('Would link Notch: 1 mail')
        ->assertSuccessful();

    expect($mail->refresh()->sender_player_id)->toBeNull();
});

it('reads sender names in batches', function () {
    $player = MinecraftPlayer::factory()->create(['uuid' => '069a79f444e94726a5befca90e38aaf5']);
    $mails = collect(['Alpha', 'Bravo', 'Charlie'])->map(fn (string $name): PlayerMail => mailWithoutSender($name));
    Http::fake(['mc-api.io/uuid/*' => Http::response(['uuid' => '069a79f444e94726a5befca90e38aaf5'])]);

    $this->artisan(LinkMailSendersByName::class, ['--batch' => 2])->assertSuccessful();

    expect($mails->map(fn (PlayerMail $mail): ?int => $mail->refresh()->sender_player_id)->all())
        ->toBe([$player->id, $player->id, $player->id]);
    Http::assertSentCount(3);
});
