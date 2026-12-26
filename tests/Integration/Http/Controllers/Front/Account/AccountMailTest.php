<?php

namespace Tests\Integration\Http\Controllers\Front\Account;

use App\Domains\MinecraftPlayerMail\Data\MailCategory;
use App\Domains\MinecraftPlayerMail\Events\PlayerMailReceived;
use App\Domains\MinecraftPlayers\Events\MinecraftPlayerUpdated;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMail;
use App\Models\PlayerMailRecipient;
use Illuminate\Support\Facades\Event;
use Tests\Support\SocialPlayers;

beforeEach(function () {
    Event::fake([MinecraftPlayerUpdated::class]);
});

function mailTo(MinecraftPlayer $player, array $mail = [], array $recipient = []): PlayerMailRecipient
{
    return PlayerMailRecipient::factory()->create([
        'mail_id' => PlayerMail::factory()->create($mail)->id,
        'player_id' => $player->id,
        ...$recipient,
    ]);
}

it('requires login', function () {
    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
});

it('asks the player to link a Minecraft account when none is linked', function () {
    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL))
        ->assertOk()
        ->assertSee('No Minecraft account linked')
        ->assertDontSee('Write mail');
});

it('lists mail of every linked player and not mail of other players', function () {
    $player = SocialPlayers::linked();
    $secondPlayer = SocialPlayers::linked($player->account);
    $otherPlayer = SocialPlayers::linked();
    mailTo($player, ['subject' => 'First player mail']);
    mailTo($secondPlayer, ['subject' => 'Second player mail']);
    mailTo($otherPlayer, ['subject' => 'Someone else mail']);

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL))
        ->assertOk()
        ->assertSee('First player mail')
        ->assertSee('Second player mail')
        ->assertDontSee('Someone else mail');
});

it('shows the unread mail count in the account tabs', function () {
    $player = SocialPlayers::linked();
    mailTo($player);
    mailTo($player);
    mailTo($player, recipient: ['read_at' => now()]);

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_PROFILE))
        ->assertOk()
        ->assertSeeInOrder(['Mail', '2', 'unread']);
});

it('opens mail and marks it as read', function () {
    $this->freezeSecond();
    $player = SocialPlayers::linked();
    $recipient = mailTo($player, ['subject' => 'Hello', 'body' => 'Welcome to the server']);

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SHOW, $recipient->id))
        ->assertOk()
        ->assertSee('Hello')
        ->assertSee('Welcome to the server');

    expect($recipient->refresh()->read_at)->toEqual(now());
});

it('does not show mail of another account', function () {
    $player = SocialPlayers::linked();
    $otherRecipient = mailTo(SocialPlayers::linked());

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SHOW, $otherRecipient->id))
        ->assertNotFound();

    $this->actingAs($player->account)
        ->patch(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_UNREAD, $otherRecipient->id))
        ->assertNotFound();

    expect($otherRecipient->refresh()->read_at)->toBeNull();
});

it('keeps MiniMessage text as data and escapes HTML in mail', function () {
    $player = SocialPlayers::linked();
    $recipient = mailTo($player, ['body' => '<red>Hi</red> <script>alert(1)</script>']);

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SHOW, $recipient->id))
        ->assertOk()
        ->assertSee('data-minimessage="&lt;red&gt;Hi&lt;/red&gt; &lt;script&gt;alert(1)&lt;/script&gt;"', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('marks mail as unread and as read', function () {
    $player = SocialPlayers::linked();
    $recipient = mailTo($player, recipient: ['read_at' => now()]);

    $this->actingAs($player->account)
        ->patch(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_UNREAD, $recipient->id))
        ->assertRedirect(route(RoutesWebFront::FRONT_ACCOUNT_MAIL))
        ->assertSessionHas('success', 'Mail marked as unread.');

    expect($recipient->refresh()->read_at)->toBeNull();

    $this->actingAs($player->account)
        ->patch(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_READ, $recipient->id))
        ->assertSessionHas('success', 'Mail marked as read.');

    expect($recipient->refresh()->read_at)->not->toBeNull();
});

it('replies to the sender from the player that received the mail', function () {
    $player = SocialPlayers::linked();
    $sender = MinecraftPlayer::factory()->create(['alias' => 'Notch']);
    $recipient = mailTo($player, ['sender_player_id' => $sender->id, 'subject' => 'Hello']);

    $this->actingAs($player->account)
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_REPLY, $recipient->id), [
            'subject' => 'Re: Hello',
            'body' => '<green>Thanks!</green>',
        ])
        ->assertRedirect(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SHOW, $recipient->id))
        ->assertSessionHas('success', 'Reply sent.');

    $reply = PlayerMail::where('sender_player_id', $player->id)->sole();
    expect($reply->subject)->toBe('Re: Hello')
        ->and($reply->body)->toBe('<green>Thanks!</green>')
        ->and($reply->category)->toBe(MailCategory::DIRECT)
        ->and($reply->recipients()->sole()->player_id)->toBe($sender->id);
});

it('does not allow a reply to mail without a sending player', function (MailCategory $category, string $label) {
    $player = SocialPlayers::linked();
    $recipient = mailTo($player, ['sender_player_id' => null, 'category' => $category]);

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL))
        ->assertOk()
        ->assertSee(">{$label}</span>", false);

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SHOW, $recipient->id))
        ->assertOk()
        ->assertSee(">{$label}</span>", false)
        ->assertDontSee('Send reply');

    $this->actingAs($player->account)
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_REPLY, $recipient->id), [
            'subject' => 'Re: News',
            'body' => 'Thanks',
        ])
        ->assertNotFound();
})->with([
    'announcement' => [MailCategory::ANNOUNCEMENT, 'Announcement'],
    'system' => [MailCategory::SYSTEM, 'System'],
]);

it('sends mail to a player by their Minecraft name', function () {
    $player = SocialPlayers::linked();
    $otherPlayer = MinecraftPlayer::factory()->create(['alias' => 'Steve']);

    $this->actingAs($player->account)
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_STORE), [
            'recipient' => 'steve',
            'subject' => 'Hi',
            'body' => 'Want to build together?',
        ])
        ->assertRedirect(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SENT))
        ->assertSessionHas('success', 'Mail sent to Steve.');

    $mail = PlayerMail::where('sender_player_id', $player->id)->sole();
    expect($mail->recipients()->sole()->player_id)->toBe($otherPlayer->id);
});

it('rejects mail to a player that has never joined', function () {
    $player = SocialPlayers::linked();

    $this->actingAs($player->account)
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_STORE), [
            'recipient' => 'Nobody',
            'subject' => 'Hi',
            'body' => 'Hello',
        ])
        ->assertSessionHasErrors(['recipient' => 'No player with this name has joined the server.']);

    expect(PlayerMail::count())->toBe(0);
});

it('finds a recipient by their Minecraft name while the mail is written', function () {
    $player = SocialPlayers::linked();
    MinecraftPlayer::factory()->create(['alias' => 'Steve']);

    $this->actingAs($player->account)
        ->getJson(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_RECIPIENT, ['name' => 'steve']))
        ->assertOk()
        ->assertExactJson(['found' => true, 'alias' => 'Steve', 'message' => null]);
});

it('checks the recipient name on the write mail page', function () {
    $player = SocialPlayers::linked();

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_CREATE, ['to' => 'Steve']))
        ->assertOk()
        ->assertSee('data-mail-recipient-lookup="'.route(RoutesWebFront::FRONT_ACCOUNT_MAIL_RECIPIENT).'"', false)
        ->assertSee('value="Steve"', false);
});

it('tells the writer when a recipient has never joined', function () {
    $player = SocialPlayers::linked();

    $this->actingAs($player->account)
        ->getJson(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_RECIPIENT, ['name' => 'Nobody']))
        ->assertOk()
        ->assertExactJson([
            'found' => false,
            'alias' => null,
            'message' => 'No player with this name has joined the server.',
        ]);
});

it('requires login to find a recipient', function () {
    $this->getJson(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_RECIPIENT, ['name' => 'Steve']))
        ->assertUnauthorized();
});

it('rejects mail sent as a player of another account', function () {
    $player = SocialPlayers::linked();
    $otherPlayer = SocialPlayers::linked();
    MinecraftPlayer::factory()->create(['alias' => 'Steve']);

    $this->actingAs($player->account)
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_STORE), [
            'sender_player_id' => $otherPlayer->id,
            'recipient' => 'Steve',
            'subject' => 'Hi',
            'body' => 'Hello',
        ])
        ->assertSessionHasErrors(['sender_player_id' => 'The selected sender is invalid.']);

    expect(PlayerMail::count())->toBe(0);
});

it('requires a recipient, subject and message', function () {
    $player = SocialPlayers::linked();

    $this->actingAs($player->account)
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_STORE), [])
        ->assertSessionHasErrors([
            'recipient' => 'The recipient field is required.',
            'subject' => 'The subject field is required.',
            'body' => 'The message field is required.',
        ]);
});

it('lists mail sent by every linked player and not mail sent by other players', function () {
    $player = SocialPlayers::linked();
    $secondPlayer = SocialPlayers::linked($player->account);
    $steve = MinecraftPlayer::factory()->create(['alias' => 'Steve']);
    $alex = MinecraftPlayer::factory()->create(['alias' => 'Alex']);
    mailTo($steve, ['sender_player_id' => $player->id, 'subject' => 'From first player']);
    mailTo($alex, ['sender_player_id' => $secondPlayer->id, 'subject' => 'From second player']);
    mailTo($player, ['subject' => 'Received mail']);

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SENT))
        ->assertOk()
        ->assertSee('Sent messages')
        ->assertSee('From first player')
        ->assertSee('To Steve')
        ->assertSee('From second player')
        ->assertSee('To Alex')
        ->assertDontSee('Received mail');
});

it('shows sent mail to a recipient that deleted their copy', function () {
    $player = SocialPlayers::linked();
    $steve = MinecraftPlayer::factory()->create(['alias' => 'Steve']);
    $recipient = mailTo($steve, ['sender_player_id' => $player->id, 'subject' => 'Hi', 'body' => 'Long message']);
    $recipient->delete();

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SENT_SHOW, $recipient->mail_id))
        ->assertOk()
        ->assertSee('Steve')
        ->assertSee('Long message');
});

it('does not show mail sent by another account', function () {
    $player = SocialPlayers::linked();
    $otherRecipient = mailTo(MinecraftPlayer::factory()->create(), ['sender_player_id' => SocialPlayers::linked()->id]);

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SENT_SHOW, $otherRecipient->mail_id))
        ->assertNotFound();
});

it('tells the game servers that the recipient received mail', function () {
    Event::fake([PlayerMailReceived::class]);
    $player = SocialPlayers::linked();
    $steve = MinecraftPlayer::factory()->create(['alias' => 'Steve']);

    $this->actingAs($player->account)
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_STORE), [
            'recipient' => 'Steve',
            'subject' => 'Hi',
            'body' => 'Hello',
        ]);

    Event::assertDispatched(
        PlayerMailReceived::class,
        fn (PlayerMailReceived $event): bool => $event->playerIds === [$steve->id]
            && $event->category === MailCategory::DIRECT
            && $event->senderName === $player->alias,
    );
});

it('rejects mail to the sender or to another player of the same account', function (bool $sameAccountAlt) {
    $player = SocialPlayers::linked();
    $recipient = $sameAccountAlt
        ? SocialPlayers::linked($player->account)
        : $player;
    $recipient->update(['alias' => 'MyAlt']);

    $this->actingAs($player->account)
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_STORE), [
            'sender_player_id' => $player->id,
            'recipient' => 'MyAlt',
            'subject' => 'Note to self',
            'body' => 'Remember the diamonds',
        ])
        ->assertSessionHasErrors(['recipient' => "You can't send mail to yourself."]);

    expect(PlayerMail::count())->toBe(0);
})->with([
    'same player' => false,
    'alt of the same account' => true,
]);

it('does not allow a reply to mail that the player sent to themselves', function () {
    $player = SocialPlayers::linked();
    $recipient = mailTo($player, ['sender_player_id' => $player->id, 'subject' => 'Old note']);

    $this->actingAs($player->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_SHOW, $recipient->id))
        ->assertOk()
        ->assertDontSee('Send reply');

    $this->actingAs($player->account)
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_MAIL_REPLY, $recipient->id), [
            'subject' => 'Re: Old note',
            'body' => 'Thanks',
        ])
        ->assertNotFound();
});
