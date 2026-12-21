<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\PlayerMail\Data\MailCategory;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMail;
use App\Models\PlayerMailRecipient;

it('requires a server token to access the inbox', function () {
    $player = MinecraftPlayer::factory()->create();

    $this->getJson("http://api.localhost/v3/players/{$player->uuid}/mail")
        ->assertUnauthorized();
});

it('sends direct mail between players without website accounts', function () {
    $this->travelTo('2026-11-15 12:00:00');
    $sender = MinecraftPlayer::factory()->create(['account_id' => null, 'alias' => 'SenderAlias']);
    $recipient = MinecraftPlayer::factory()->create(['account_id' => null]);

    $response = $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$sender->uuid}/mail", [
            'recipient_uuid' => $recipient->uuid,
            'subject' => 'Hello',
            'body' => 'Are you online?',
            'category' => 'announcement',
        ]);

    $response
        ->assertCreated()
        ->assertJsonPath('category', 'direct')
        ->assertJsonPath('sender', 'SenderAlias')
        ->assertJsonPath('subject', 'Hello')
        ->assertJsonPath('body', 'Are you online?')
        ->assertJsonPath('read_at', null)
        ->assertJsonPath('received_at', '2026-11-15T12:00:00.000000Z');

    $mailId = $response->json('id');

    $this->assertDatabaseHas('player_mails', [
        'id' => $mailId,
        'sender_player_id' => $sender->id,
        'sender_name' => 'SenderAlias',
        'category' => MailCategory::DIRECT->value,
        'subject' => 'Hello',
        'body' => 'Are you online?',
    ]);
    $this->assertDatabaseHas('player_mail_recipients', [
        'mail_id' => $mailId,
        'player_id' => $recipient->id,
    ]);
});

it('rejects invalid direct mail without creating records', function () {
    $sender = MinecraftPlayer::factory()->create();

    $response = $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$sender->uuid}/mail", []);

    $response
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'recipient_uuid' => 'The recipient uuid field is required.',
            'subject' => 'The subject field is required.',
            'body' => 'The body field is required.',
        ]);

    $this->assertDatabaseCount('player_mails', 0);
    $this->assertDatabaseCount('player_mail_recipients', 0);
});

it('validates recipient UUID and message length limits', function () {
    $sender = MinecraftPlayer::factory()->create();

    $response = $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$sender->uuid}/mail", [
            'recipient_uuid' => 'not-a-uuid',
            'subject' => str_repeat('s', 192),
            'body' => str_repeat('b', 5001),
        ]);

    $response
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'recipient_uuid' => 'not-a-uuid is not a valid Minecraft UUID',
            'subject' => 'The subject may not be greater than 191 characters.',
            'body' => 'The body may not be greater than 5000 characters.',
        ]);

    $this->assertDatabaseCount('player_mails', 0);
    $this->assertDatabaseCount('player_mail_recipients', 0);
});

it('limits direct mail sends per player across UUID formats', function () {
    $sender = MinecraftPlayer::factory()->create();
    $recipient = MinecraftPlayer::factory()->create();
    $fullUuid = (new MinecraftUUID($sender->uuid))->full();
    $this->withServerToken();

    for ($sendNumber = 0; $sendNumber < 5; $sendNumber++) {
        $uuid = $sendNumber % 2 === 0 ? $fullUuid : $sender->uuid;

        $this->postJson("http://api.localhost/v3/players/{$uuid}/mail", [
            'recipient_uuid' => $recipient->uuid,
            'subject' => 'Hello',
            'body' => 'A message',
        ])->assertCreated();
    }

    $this->postJson("http://api.localhost/v3/players/{$sender->uuid}/mail", [
        'recipient_uuid' => $recipient->uuid,
        'subject' => 'Too many',
        'body' => 'This message should be rejected.',
    ])->assertTooManyRequests();

    $this->assertDatabaseCount('player_mails', 5);
});

it('returns only inbox metadata belonging to the requested player', function () {
    $player = MinecraftPlayer::factory()->create();
    $otherPlayer = MinecraftPlayer::factory()->create();
    $mail = PlayerMail::factory()->create([
        'subject' => 'For me',
        'body' => 'private message body',
    ]);
    $otherMail = PlayerMail::factory()->create([
        'subject' => 'For someone else',
    ]);
    PlayerMailRecipient::factory()->create([
        'mail_id' => $mail->id,
        'player_id' => $player->id,
        'received_at' => '2026-11-15 12:00:00',
    ]);
    PlayerMailRecipient::factory()->create([
        'mail_id' => $otherMail->id,
        'player_id' => $otherPlayer->id,
    ]);

    $response = $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/mail");

    $response
        ->assertOk()
        ->assertExactJson([
            'data' => [[
                'id' => $mail->id,
                'category' => MailCategory::DIRECT->value,
                'sender' => $mail->sender_name,
                'subject' => 'For me',
                'read_at' => null,
                'received_at' => '2026-11-15T12:00:00.000000Z',
            ]],
            'next_cursor' => null,
        ])
        ->assertJsonMissingPath('data.0.body');
});

it('paginates the inbox with a cursor and filters by category', function () {
    $player = MinecraftPlayer::factory()->create();
    $directMail = PlayerMail::factory()->create([
        'category' => MailCategory::DIRECT,
    ]);
    $announcement = PlayerMail::factory()->create([
        'category' => MailCategory::ANNOUNCEMENT,
    ]);
    PlayerMailRecipient::factory()->create([
        'mail_id' => $directMail->id,
        'player_id' => $player->id,
        'received_at' => '2026-11-15 12:00:00',
    ]);
    PlayerMailRecipient::factory()->create([
        'mail_id' => $announcement->id,
        'player_id' => $player->id,
        'received_at' => '2026-11-15 12:00:00',
    ]);

    $firstPage = $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/mail?per_page=1&category=direct");

    $firstPage
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.category', 'direct')
        ->assertJsonPath('data.0.id', $directMail->id)
        ->assertJsonPath('next_cursor', null);

    $allMail = $this->getJson("http://api.localhost/v3/players/{$player->uuid}/mail?per_page=1");

    $allMail
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $announcement->id)
        ->assertJsonStructure(['next_cursor']);
    expect($allMail->json('next_cursor'))->toBeString();

    $nextPage = $this->getJson('http://api.localhost/v3/players/'.$player->uuid.'/mail?'.http_build_query([
        'per_page' => 1,
        'cursor' => $allMail->json('next_cursor'),
    ]));

    $nextPage
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $directMail->id);
});

it('preserves the first read timestamp and supports marking mail unread', function () {
    $player = MinecraftPlayer::factory()->create();
    $mail = PlayerMail::factory()->create();
    $recipient = PlayerMailRecipient::factory()->create([
        'mail_id' => $mail->id,
        'player_id' => $player->id,
    ]);

    $this->travelTo('2026-11-15 12:00:00');
    $this->withServerToken()
        ->patchJson("http://api.localhost/v3/players/{$player->uuid}/mail/{$mail->id}/read")
        ->assertOk()
        ->assertJsonPath('id', $mail->id)
        ->assertJsonPath('read_at', '2026-11-15T12:00:00.000000Z');

    $this->travel(1)->minute();
    $this->patchJson("http://api.localhost/v3/players/{$player->uuid}/mail/{$mail->id}/read")
        ->assertOk()
        ->assertJsonPath('read_at', '2026-11-15T12:00:00.000000Z');
    expect($recipient->fresh()->read_at->toDateTimeString())->toBe('2026-11-15 12:00:00');

    $this->patchJson("http://api.localhost/v3/players/{$player->uuid}/mail/{$mail->id}/unread")
        ->assertOk()
        ->assertJsonPath('read_at', null);
    expect($recipient->fresh()->read_at)->toBeNull();

    $this->getJson("http://api.localhost/v3/players/{$player->uuid}/mail/unread-count")
        ->assertOk()
        ->assertJsonPath('count', 1);
});

it('returns not found and changes nothing when acting on mail owned by another player', function (string $method, string $suffix) {
    $player = MinecraftPlayer::factory()->create();
    $owner = MinecraftPlayer::factory()->create();
    $mail = PlayerMail::factory()->create();
    $recipient = PlayerMailRecipient::factory()->create([
        'mail_id' => $mail->id,
        'player_id' => $owner->id,
        'read_at' => '2026-11-15 12:00:00',
    ]);

    $this->withServerToken()
        ->json($method, "http://api.localhost/v3/players/{$player->uuid}/mail/{$mail->id}{$suffix}")
        ->assertNotFound();

    $this->assertNotSoftDeleted($recipient);
    expect($recipient->fresh()->read_at->toDateTimeString())->toBe('2026-11-15 12:00:00');
})->with([
    'show' => ['GET', ''],
    'mark read' => ['PATCH', '/read'],
    'mark unread' => ['PATCH', '/unread'],
    'delete' => ['DELETE', ''],
]);

it('shows the full mail including its body to the recipient', function () {
    $player = MinecraftPlayer::factory()->create();
    $mail = PlayerMail::factory()->create([
        'sender_name' => 'Friend',
        'category' => MailCategory::DIRECT,
        'subject' => 'Meet up',
        'body' => 'Meet at spawn at noon.',
    ]);
    PlayerMailRecipient::factory()->create([
        'mail_id' => $mail->id,
        'player_id' => $player->id,
        'received_at' => '2026-11-15 12:00:00',
    ]);

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/mail/{$mail->id}")
        ->assertOk()
        ->assertExactJson([
            'id' => $mail->id,
            'category' => 'direct',
            'sender' => 'Friend',
            'subject' => 'Meet up',
            'body' => 'Meet at spawn at noon.',
            'read_at' => null,
            'received_at' => '2026-11-15T12:00:00.000000Z',
        ]);
});

it('returns not found without creating mail when the sender or recipient has never joined', function (bool $senderExists) {
    $knownPlayer = MinecraftPlayer::factory()->create();
    $unknownUuid = '069a79f444e94726a5befca90e38aaf5';
    $senderUuid = $senderExists ? $knownPlayer->uuid : $unknownUuid;
    $recipientUuid = $senderExists ? $unknownUuid : $knownPlayer->uuid;

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$senderUuid}/mail", [
            'recipient_uuid' => $recipientUuid,
            'subject' => 'Hello',
            'body' => 'Anyone there?',
        ])
        ->assertNotFound();

    $this->assertDatabaseCount('player_mails', 0);
    $this->assertDatabaseCount('player_mail_recipients', 0);
})->with([
    'unknown recipient' => true,
    'unknown sender' => false,
]);

it('counts only the requested player\'s unread mail', function () {
    $player = MinecraftPlayer::factory()->create();
    $otherPlayer = MinecraftPlayer::factory()->create();
    PlayerMailRecipient::factory()->create(['player_id' => $player->id]);
    PlayerMailRecipient::factory()->create(['player_id' => $player->id, 'read_at' => now()]);
    PlayerMailRecipient::factory()->create(['player_id' => $otherPlayer->id]);

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/mail/unread-count")
        ->assertOk()
        ->assertExactJson(['count' => 1]);
});

it('rejects inbox requests with an unknown category or oversized page', function () {
    $player = MinecraftPlayer::factory()->create();

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/mail?category=spam&per_page=101")
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'category' => 'The selected category is invalid.',
            'per_page' => 'The per page may not be greater than 100.',
        ]);
});

it('deletes mail only from the recipient inbox', function () {
    $player = MinecraftPlayer::factory()->create();
    $mail = PlayerMail::factory()->create();
    $recipient = PlayerMailRecipient::factory()->create([
        'mail_id' => $mail->id,
        'player_id' => $player->id,
    ]);

    $this->withServerToken()
        ->deleteJson("http://api.localhost/v3/players/{$player->uuid}/mail/{$mail->id}")
        ->assertOk()
        ->assertExactJson([]);

    $this->assertSoftDeleted($recipient);
    $this->assertModelExists($mail);
    $this->getJson("http://api.localhost/v3/players/{$player->uuid}/mail/unread-count")
        ->assertJsonPath('count', 0);
});

it('rejects mail to the sender or to another player of the same account', function (bool $sameAccountAlt) {
    $account = Account::factory()->create();
    $sender = MinecraftPlayer::factory()->create(['account_id' => $account->id]);
    $recipient = $sameAccountAlt
        ? MinecraftPlayer::factory()->create(['account_id' => $account->id])
        : $sender;

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$sender->uuid}/mail", [
            'recipient_uuid' => $recipient->uuid,
            'subject' => 'Note to self',
            'body' => 'Remember the diamonds',
        ])
        ->assertInvalid(['recipient_uuid' => "You can't send mail to yourself."]);

    $this->assertDatabaseCount('player_mails', 0);
    $this->assertDatabaseCount('player_mail_recipients', 0);
})->with([
    'same player' => false,
    'alt of the same account' => true,
]);
