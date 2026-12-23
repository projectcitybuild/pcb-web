<?php

use App\Console\Commands\SetMailSenderPlayer;
use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMail;

function mailFromName(string $senderName, ?MinecraftPlayer $sender = null, MailCategory $category = MailCategory::DIRECT): PlayerMail
{
    return PlayerMail::factory()->create([
        'sender_player_id' => $sender?->id,
        'sender_name' => $senderName,
        'category' => $category,
    ]);
}

it('links all mail without a sender player that has the sender name', function () {
    $player = MinecraftPlayer::factory()->create(['alias' => 'Wairoa']);
    $direct = mailFromName('Wairoa');
    $otherCase = mailFromName('wairoa');
    $announcement = mailFromName('Wairoa', category: MailCategory::ANNOUNCEMENT);

    $this->artisan(SetMailSenderPlayer::class, ['sender_name' => 'Wairoa', 'player_id' => $player->id])
        ->expectsConfirmation('Continue?', 'yes')
        ->expectsOutputToContain('Linked 3 mail')
        ->assertSuccessful();

    expect([$direct, $otherCase, $announcement])
        ->each(fn ($mail) => $mail->refresh()->sender_player_id->toBe($player->id));
});

it('does not change mail of another name or mail that already has a sender player', function () {
    $player = MinecraftPlayer::factory()->create();
    $existingSender = MinecraftPlayer::factory()->create();
    $otherName = mailFromName('Steve');
    $alreadyLinked = mailFromName('Wairoa', $existingSender);

    $this->artisan(SetMailSenderPlayer::class, ['sender_name' => 'Wairoa', 'player_id' => $player->id])
        ->expectsOutputToContain('No mail without a sender player')
        ->assertSuccessful();

    expect($otherName->refresh()->sender_player_id)->toBeNull()
        ->and($alreadyLinked->refresh()->sender_player_id)->toBe($existingSender->id);
});

it('changes nothing when the change is not confirmed', function () {
    $player = MinecraftPlayer::factory()->create();
    $mail = mailFromName('Wairoa');

    $this->artisan(SetMailSenderPlayer::class, ['sender_name' => 'Wairoa', 'player_id' => $player->id])
        ->expectsConfirmation('Continue?', 'no')
        ->assertFailed();

    expect($mail->refresh()->sender_player_id)->toBeNull();
});

it('links without asking when forced', function () {
    $player = MinecraftPlayer::factory()->create();
    $mail = mailFromName('Wairoa');

    $this->artisan(SetMailSenderPlayer::class, ['sender_name' => 'Wairoa', 'player_id' => $player->id, '--force' => true])
        ->assertSuccessful();

    expect($mail->refresh()->sender_player_id)->toBe($player->id);
});

it('fails for a player ID that does not exist', function () {
    $mail = mailFromName('Wairoa');

    $this->artisan(SetMailSenderPlayer::class, ['sender_name' => 'Wairoa', 'player_id' => 999999])
        ->expectsOutputToContain('No player has the ID 999999')
        ->assertFailed();

    expect($mail->refresh()->sender_player_id)->toBeNull();
});
