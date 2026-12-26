<?php

namespace Tests\Integration\Http\Controllers\Front\Account\Settings;

use App\Domains\MinecraftPlayers\Events\MinecraftPlayerUpdated;
use App\Http\Routes\RoutesWebFront;
use App\Models\Account;
use App\Models\AccountBlock;
use App\Models\AccountFriendRequest;
use App\Models\AccountFriendship;
use Illuminate\Support\Facades\Event;
use Tests\Support\SocialPlayers;

beforeEach(function () {
    Event::fake([MinecraftPlayerUpdated::class]);
});

it('requires login', function () {
    $this->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL))
        ->assertRedirect(route(RoutesWebFront::FRONT_LOGIN));
});

it('shows empty states', function () {
    $this->actingAs(Account::factory()->create())
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL))
        ->assertOk()
        ->assertSee('No friends yet')
        ->assertSee("You haven't blocked anyone")
        ->assertDontSee('Sent requests');
});

it('lists friends, requests and blocks', function () {
    $me = SocialPlayers::linked();
    $friend = SocialPlayers::linked();
    $incoming = SocialPlayers::linked();
    $outgoing = SocialPlayers::linked();
    $blocked = SocialPlayers::linked();
    $blockedMe = SocialPlayers::linked();
    $expired = SocialPlayers::linked();

    AccountFriendship::factory()->between($me->account, $friend->account);
    AccountFriendRequest::factory()->create([
        'sender_account_id' => $incoming->account_id,
        'recipient_account_id' => $me->account_id,
    ]);
    AccountFriendRequest::factory()->create([
        'sender_account_id' => $me->account_id,
        'recipient_account_id' => $outgoing->account_id,
    ]);
    AccountFriendRequest::factory()->expired()->create([
        'sender_account_id' => $expired->account_id,
        'recipient_account_id' => $me->account_id,
    ]);
    AccountBlock::factory()->create([
        'blocker_account_id' => $me->account_id,
        'blocked_account_id' => $blocked->account_id,
    ]);
    AccountBlock::factory()->create([
        'blocker_account_id' => $blockedMe->account_id,
        'blocked_account_id' => $me->account_id,
    ]);

    $this->actingAs($me->account)
        ->get(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL))
        ->assertOk()
        ->assertSee($friend->alias)
        ->assertSee($incoming->alias)
        ->assertSee($outgoing->alias)
        ->assertSee($blocked->alias)
        ->assertDontSee($blockedMe->alias)
        ->assertDontSee($expired->alias);
});

it('removes a friend', function () {
    $me = SocialPlayers::linked();
    $friend = SocialPlayers::linked();
    AccountFriendship::factory()->between($me->account, $friend->account);

    $this->actingAs($me->account)
        ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_FRIEND_REMOVE, $friend->account_id))
        ->assertRedirect(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL))
        ->assertSessionHas('success');

    expect(AccountFriendship::count())->toBe(0);
});

it('accepts an incoming friend request', function () {
    $me = SocialPlayers::linked();
    $sender = SocialPlayers::linked();
    AccountFriendRequest::factory()->create([
        'sender_account_id' => $sender->account_id,
        'recipient_account_id' => $me->account_id,
    ]);

    $this->actingAs($me->account)
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_ACCEPT, $sender->account_id))
        ->assertSessionHas('success');

    expect(AccountFriendship::count())->toBe(2)
        ->and(AccountFriendRequest::count())->toBe(0);
});

it('declines an incoming friend request', function () {
    $me = SocialPlayers::linked();
    $sender = SocialPlayers::linked();
    AccountFriendRequest::factory()->create([
        'sender_account_id' => $sender->account_id,
        'recipient_account_id' => $me->account_id,
    ]);

    $this->actingAs($me->account)
        ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_DECLINE, $sender->account_id))
        ->assertSessionHas('success');

    expect(AccountFriendRequest::count())->toBe(0)
        ->and(AccountFriendship::count())->toBe(0);
});

it('cancels an outgoing friend request', function () {
    $me = SocialPlayers::linked();
    $recipient = SocialPlayers::linked();
    AccountFriendRequest::factory()->create([
        'sender_account_id' => $me->account_id,
        'recipient_account_id' => $recipient->account_id,
    ]);

    $this->actingAs($me->account)
        ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_CANCEL, $recipient->account_id))
        ->assertSessionHas('success');

    expect(AccountFriendRequest::count())->toBe(0);
});

it('cannot accept a request it sent', function () {
    $me = SocialPlayers::linked();
    $recipient = SocialPlayers::linked();
    AccountFriendRequest::factory()->create([
        'sender_account_id' => $me->account_id,
        'recipient_account_id' => $recipient->account_id,
    ]);

    $this->actingAs($me->account)
        ->post(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_REQUEST_ACCEPT, $recipient->account_id))
        ->assertSessionHas('error');

    expect(AccountFriendship::count())->toBe(0);
});

it('unblocks a player and resyncs the game servers', function () {
    $me = SocialPlayers::linked();
    $blocked = SocialPlayers::linked();
    AccountBlock::factory()->create([
        'blocker_account_id' => $me->account_id,
        'blocked_account_id' => $blocked->account_id,
    ]);

    $this->actingAs($me->account)
        ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_UNBLOCK, $blocked->account_id))
        ->assertSessionHas('success');

    expect(AccountBlock::count())->toBe(0);
    Event::assertDispatched(MinecraftPlayerUpdated::class, fn ($event) => $event->player->is($me));
    Event::assertDispatched(MinecraftPlayerUpdated::class, fn ($event) => $event->player->is($blocked));
});

it('cannot remove a block someone else made', function () {
    $me = SocialPlayers::linked();
    $blocker = SocialPlayers::linked();
    AccountBlock::factory()->create([
        'blocker_account_id' => $blocker->account_id,
        'blocked_account_id' => $me->account_id,
    ]);

    $this->actingAs($me->account)
        ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_UNBLOCK, $blocker->account_id))
        ->assertSessionHas('error');

    expect(AccountBlock::count())->toBe(1);
});

it('returns 404 for an unknown account', function () {
    $this->actingAs(Account::factory()->create())
        ->delete(route(RoutesWebFront::FRONT_ACCOUNT_SETTINGS_SOCIAL_UNBLOCK, 999999))
        ->assertNotFound();
});
