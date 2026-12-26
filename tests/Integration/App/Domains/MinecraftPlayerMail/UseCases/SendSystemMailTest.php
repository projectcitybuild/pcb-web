<?php

namespace Tests\Integration\App\Domains\MinecraftPlayerMail\UseCases;

use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use App\Domains\MinecraftPlayerMail\Events\PlayerMailReceived;
use App\Domains\MinecraftPlayerMail\UseCases\SendSystemMail;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMailRecipient;
use Illuminate\Support\Facades\Event;

it('sends system mail to only the given player', function () {
    Event::fake([PlayerMailReceived::class]);
    $player = MinecraftPlayer::factory()->create();
    MinecraftPlayer::factory()->create();

    app(SendSystemMail::class)->execute($player, 'New badge', 'You received a badge');

    $recipient = PlayerMailRecipient::query()->sole();
    expect($recipient->player_id)->toBe($player->id)
        ->and($recipient->read_at)->toBeNull()
        ->and($recipient->received_at)->not->toBeNull()
        ->and($recipient->mail->category)->toBe(MailCategory::SYSTEM)
        ->and($recipient->mail->sender_player_id)->toBeNull()
        ->and($recipient->mail->sender_name)->toBe('Project City Build')
        ->and($recipient->mail->subject)->toBe('New badge')
        ->and($recipient->mail->body)->toBe('You received a badge');

    Event::assertDispatchedTimes(PlayerMailReceived::class, 1);
    Event::assertDispatched(
        PlayerMailReceived::class,
        fn (PlayerMailReceived $event): bool => $event->playerIds === [$player->id]
            && $event->category === MailCategory::SYSTEM
            && $event->senderName === 'Project City Build',
    );
});
