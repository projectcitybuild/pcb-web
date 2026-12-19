<?php

use App\Models\AccountBlock;
use App\Models\AccountFriendRequest;
use App\Models\AccountFriendship;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\SocialPlayers;

it('requires a server token', function () {
    $player = SocialPlayers::linked();

    $this->getJson("http://api.localhost/v3/players/{$player->uuid}/friends")->assertUnauthorized();
    $this->getJson("http://api.localhost/v3/players/{$player->uuid}/friend-requests")->assertUnauthorized();
    $this->postJson("http://api.localhost/v3/players/{$player->uuid}/friend-requests")->assertUnauthorized();
});

describe('sending a friend request', function () {
    it('creates a request that expires in 7 days', function () {
        $this->freezeSecond();
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$sender->uuid}/friend-requests", [
                'target_uuid' => $recipient->uuid,
            ])
            ->assertCreated()
            ->assertJsonPath('outcome', 'sent');

        $request = AccountFriendRequest::sole();
        expect($request->sender_account_id)->toBe($sender->account_id)
            ->and($request->recipient_account_id)->toBe($recipient->account_id)
            ->and($request->expires_at->equalTo(now()->addDays(7)))->toBeTrue();
    });

    it('gives a vague error when the recipient has blocked the sender', function () {
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();
        AccountBlock::factory()->create([
            'blocker_account_id' => $recipient->account_id,
            'blocked_account_id' => $sender->account_id,
        ]);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$sender->uuid}/friend-requests", [
                'target_uuid' => $recipient->uuid,
            ])
            ->assertForbidden()
            ->assertJsonPath('id', 'friend_request_unavailable')
            ->assertJsonPath('message', 'Unable to send a friend request to that player.');

        $this->assertDatabaseCount('account_friend_requests', 0);
    });

    it('asks the sender to unblock first when they blocked the recipient', function () {
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();
        AccountBlock::factory()->create([
            'blocker_account_id' => $sender->account_id,
            'blocked_account_id' => $recipient->account_id,
        ]);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$sender->uuid}/friend-requests", [
                'target_uuid' => $recipient->uuid,
            ])
            ->assertConflict()
            ->assertJsonPath('id', 'sender_has_blocked_target');
    });

    it('rejects a request to an existing friend', function () {
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();
        AccountFriendship::factory()->between($sender->account, $recipient->account);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$sender->uuid}/friend-requests", [
                'target_uuid' => $recipient->uuid,
            ])
            ->assertConflict()
            ->assertJsonPath('id', 'already_friends');
    });

    it('rejects a duplicate pending request', function () {
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();
        AccountFriendRequest::factory()->create([
            'sender_account_id' => $sender->account_id,
            'recipient_account_id' => $recipient->account_id,
        ]);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$sender->uuid}/friend-requests", [
                'target_uuid' => $recipient->uuid,
            ])
            ->assertConflict()
            ->assertJsonPath('id', 'friend_request_already_sent');
    });

    it('allows re-sending a request that has expired', function () {
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();
        AccountFriendRequest::factory()->expired()->create([
            'sender_account_id' => $sender->account_id,
            'recipient_account_id' => $recipient->account_id,
        ]);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$sender->uuid}/friend-requests", [
                'target_uuid' => $recipient->uuid,
            ])
            ->assertCreated()
            ->assertJsonPath('outcome', 'sent');

        expect(AccountFriendRequest::sole()->expires_at->isFuture())->toBeTrue();
    });

    it('becomes friends immediately if the recipient already sent a request', function () {
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();
        AccountFriendRequest::factory()->create([
            'sender_account_id' => $recipient->account_id,
            'recipient_account_id' => $sender->account_id,
        ]);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$sender->uuid}/friend-requests", [
                'target_uuid' => $recipient->uuid,
            ])
            ->assertCreated()
            ->assertJsonPath('outcome', 'accepted');

        $this->assertDatabaseCount('account_friend_requests', 0);
        $this->assertDatabaseHas('account_friendships', ['account_id' => $sender->account_id, 'friend_account_id' => $recipient->account_id]);
        $this->assertDatabaseHas('account_friendships', ['account_id' => $recipient->account_id, 'friend_account_id' => $sender->account_id]);
    });

    it('requires both players to have PCB accounts', function () {
        $linked = SocialPlayers::linked();
        $unlinked = SocialPlayers::unlinked();

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$unlinked->uuid}/friend-requests", [
                'target_uuid' => $linked->uuid,
            ])
            ->assertForbidden()
            ->assertJsonPath('id', 'account_required');

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$linked->uuid}/friend-requests", [
                'target_uuid' => $unlinked->uuid,
            ])
            ->assertNotFound()
            ->assertJsonPath('id', 'target_account_required');
    });
});

describe('responding to a friend request', function () {
    it('accepts a request', function () {
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();
        AccountFriendRequest::factory()->create([
            'sender_account_id' => $sender->account_id,
            'recipient_account_id' => $recipient->account_id,
        ]);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$recipient->uuid}/friend-requests/{$sender->uuid}/accept")
            ->assertOk();

        $this->assertDatabaseCount('account_friend_requests', 0);
        $this->assertDatabaseCount('account_friendships', 2);
    });

    it('cannot accept your own outgoing request', function () {
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();
        AccountFriendRequest::factory()->create([
            'sender_account_id' => $sender->account_id,
            'recipient_account_id' => $recipient->account_id,
        ]);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$sender->uuid}/friend-requests/{$recipient->uuid}/accept")
            ->assertNotFound()
            ->assertJsonPath('id', 'friend_request_not_found');

        $this->assertDatabaseCount('account_friendships', 0);
    });

    it('cannot accept an expired request', function () {
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();
        AccountFriendRequest::factory()->expired()->create([
            'sender_account_id' => $sender->account_id,
            'recipient_account_id' => $recipient->account_id,
        ]);

        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$recipient->uuid}/friend-requests/{$sender->uuid}/accept")
            ->assertNotFound();

        $this->assertDatabaseCount('account_friendships', 0);
    });

    it('declines a request', function () {
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();
        AccountFriendRequest::factory()->create([
            'sender_account_id' => $sender->account_id,
            'recipient_account_id' => $recipient->account_id,
        ]);

        $this->withServerToken()
            ->deleteJson("http://api.localhost/v3/players/{$recipient->uuid}/friend-requests/{$sender->uuid}")
            ->assertOk();

        $this->assertDatabaseCount('account_friend_requests', 0);
        $this->assertDatabaseCount('account_friendships', 0);
    });

    it('returns not found when declining a request that does not exist', function () {
        $sender = SocialPlayers::linked();
        $recipient = SocialPlayers::linked();

        $this->withServerToken()
            ->deleteJson("http://api.localhost/v3/players/{$recipient->uuid}/friend-requests/{$sender->uuid}")
            ->assertNotFound()
            ->assertJsonPath('id', 'friend_request_not_found');
    });
});

it('lists pending incoming and outgoing requests, excluding expired ones', function () {
    $player = SocialPlayers::linked();
    $incoming = SocialPlayers::linked();
    $outgoing = SocialPlayers::linked();
    $expired = SocialPlayers::linked();
    AccountFriendRequest::factory()->create(['sender_account_id' => $incoming->account_id, 'recipient_account_id' => $player->account_id]);
    AccountFriendRequest::factory()->create(['sender_account_id' => $player->account_id, 'recipient_account_id' => $outgoing->account_id]);
    AccountFriendRequest::factory()->expired()->create(['sender_account_id' => $expired->account_id, 'recipient_account_id' => $player->account_id]);

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/friend-requests")
        ->assertOk()
        ->assertJsonCount(1, 'incoming')
        ->assertJsonPath('incoming.0.name', $incoming->alias)
        ->assertJsonCount(1, 'outgoing')
        ->assertJsonPath('outgoing.0.name', $outgoing->alias);
});

it('lists friends', function () {
    $player = SocialPlayers::linked();
    $friend = SocialPlayers::linked();
    SocialPlayers::linked(); // not a friend
    AccountFriendship::factory()->between($player->account, $friend->account);

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$player->uuid}/friends")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', $friend->alias);
});

it('removes a friend for both players', function () {
    $player = SocialPlayers::linked();
    $friend = SocialPlayers::linked();
    AccountFriendship::factory()->between($player->account, $friend->account);

    $this->withServerToken()
        ->deleteJson("http://api.localhost/v3/players/{$player->uuid}/friends/{$friend->uuid}")
        ->assertOk();

    $this->assertDatabaseCount('account_friendships', 0);
});

it('returns not found when removing someone who is not a friend', function () {
    $player = SocialPlayers::linked();
    $other = SocialPlayers::linked();

    $this->withServerToken()
        ->deleteJson("http://api.localhost/v3/players/{$player->uuid}/friends/{$other->uuid}")
        ->assertNotFound()
        ->assertJsonPath('id', 'not_friends');
});

it('prunes expired friend requests', function () {
    AccountFriendRequest::factory()->expired()->create();
    $pending = AccountFriendRequest::factory()->create();

    Artisan::call('model:prune', ['--model' => [AccountFriendRequest::class]]);

    expect(AccountFriendRequest::pluck('id')->all())->toBe([$pending->id]);
});
