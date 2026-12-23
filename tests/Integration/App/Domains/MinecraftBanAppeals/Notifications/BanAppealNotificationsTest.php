<?php

use App\Core\Data\JobQueue;
use App\Core\Data\NotificationChannel;
use App\Domains\MinecraftBanAppeals\Notifications\BanAppealConfirmationNotification;
use App\Domains\MinecraftBanAppeals\Notifications\BanAppealUpdatedNotification;
use App\Models\BanAppeal;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;

it('emails the appellant a confirmation on the interactive queue', function () {
    $banAppeal = BanAppeal::factory()->create();
    $notification = new BanAppealConfirmationNotification($banAppeal);

    $mail = $notification->toMail($banAppeal);

    expect($mail->subject)->toBe('Ban Appeal Submitted')
        ->and($mail->greeting)->toBe('Your ban appeal has been received')
        ->and($mail->actionText)->toBe('Check Appeal');
    expect($notification->viaQueues())->toBe([
        NotificationChannel::MAIL->value => JobQueue::INTERACTIVE->value,
        NotificationChannel::DISCORD->value => JobQueue::DEFAULT->value,
    ]);
});

it('opens a seven day unban poll in the Discord thread', function () {
    $banAppeal = BanAppeal::factory()->create();

    $poll = (new BanAppealConfirmationNotification($banAppeal))->toDiscord($banAppeal)->poll->toJson();

    expect($poll)->toMatchArray([
        'question' => ['text' => 'Unban?'],
        'duration' => 168,
    ])
        ->and(array_column(array_column($poll['answers'], 'poll_media'), 'text'))->toBe(['Yes', 'No']);
});

it('describes the appeal with the appellant\'s reason in the Discord embed', function () {
    $ban = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create(['banner_player_id' => null]);
    $banAppeal = BanAppeal::factory()->create([
        'game_ban_id' => $ban->id,
        'unban_reason' => 'I was wrongly banned',
    ]);

    $embed = (new BanAppealConfirmationNotification($banAppeal))->toDiscord($banAppeal)->embeds[0]->toJson();

    expect($embed['description'])->toBe('I was wrongly banned')
        ->and(collect($embed['fields'])->firstWhere('name', 'Banning Staff')['value'])->toBe('No Alias');
});

it('emails the appellant a link to the decision on the interactive queue', function () {
    $notification = new BanAppealUpdatedNotification('https://example.test/appeal/1?signature=abc');

    $mail = $notification->toMail(BanAppeal::factory()->make());

    expect($mail->subject)->toBe('Ban Appeal Update')
        ->and($mail->greeting)->toBe('A decision has been reached on your ban appeal')
        ->and($mail->actionUrl)->toBe('https://example.test/appeal/1?signature=abc');
    expect($notification->via(null))->toBe([NotificationChannel::MAIL->value])
        ->and($notification->viaQueues())->toBe([NotificationChannel::MAIL->value => JobQueue::INTERACTIVE->value]);
});
