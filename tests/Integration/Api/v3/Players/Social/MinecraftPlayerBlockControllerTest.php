<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftEventBus\Events\MinecraftPlayerUpdated;
use App\Models\AccountBlock;
use App\Models\AccountFriendRequest;
use App\Models\AccountFriendship;
use Illuminate\Support\Facades\Event;
use Tests\Support\SocialPlayers;

beforeEach(function () {
    Event::fake([MinecraftPlayerUpdated::class]);
});

it('requires a server token', function () {
    $player = SocialPlayers::linked();

    $this->getJson("http://api.localhost/v3/players/{$player->uuid}/blocks")->assertUnauthorized();
    $this->postJson("http://api.localhost/v3/players/{$player->uuid}/blocks")->assertUnauthorized();
    $this->deleteJson("http://api.localhost/v3/players/{$player->uuid}/blocks/{$player->uuid}")->assertUnauthorized();
});

it('blocks another player', function () {
    $blocker = SocialPlayers::linked();
    $blocked = SocialPlayers::linked();

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks", [
            'target_uuid' => $blocked->uuid,
        ])
        ->assertCreated()
        ->assertJsonPath('name', $blocked->alias)
        ->assertJsonPath('uuids', [(new MinecraftUUID($blocked->uuid))->full()]);

    $this->assertDatabaseHas('account_blocks', [
        'blocker_account_id' => $blocker->account_id,
        'blocked_account_id' => $blocked->account_id,
    ]);
});

it('accepts hyphenated UUIDs', function () {
    $blocker = SocialPlayers::linked();
    $blocked = SocialPlayers::linked();
    $blockerUuid = (new MinecraftUUID($blocker->uuid))->full();

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$blockerUuid}/blocks", [
            'target_uuid' => (new MinecraftUUID($blocked->uuid))->full(),
        ])
        ->assertCreated();

    $this->assertDatabaseHas('account_blocks', [
        'blocker_account_id' => $blocker->account_id,
        'blocked_account_id' => $blocked->account_id,
    ]);
});

it('removes friendship and pending requests in both directions when blocking', function () {
    $blocker = SocialPlayers::linked();
    $blocked = SocialPlayers::linked();
    AccountFriendship::factory()->between($blocker->account, $blocked->account);
    AccountFriendRequest::factory()->create([
        'sender_account_id' => $blocker->account_id,
        'recipient_account_id' => $blocked->account_id,
    ]);
    AccountFriendRequest::factory()->create([
        'sender_account_id' => $blocked->account_id,
        'recipient_account_id' => $blocker->account_id,
    ]);

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks", [
            'target_uuid' => $blocked->uuid,
        ])
        ->assertCreated();

    $this->assertDatabaseCount('account_friendships', 0);
    $this->assertDatabaseCount('account_friend_requests', 0);
});

it('leaves unrelated friendships alone when blocking', function () {
    $blocker = SocialPlayers::linked();
    $blocked = SocialPlayers::linked();
    $friend = SocialPlayers::linked();
    AccountFriendship::factory()->between($blocker->account, $friend->account);

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks", [
            'target_uuid' => $blocked->uuid,
        ])
        ->assertCreated();

    $this->assertDatabaseCount('account_friendships', 2);
});

it('tells servers to re-sync every player on both accounts', function () {
    $blocker = SocialPlayers::linked();
    $blockerAlt = SocialPlayers::linked($blocker->account);
    $blocked = SocialPlayers::linked();

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks", [
            'target_uuid' => $blocked->uuid,
        ])
        ->assertCreated();

    Event::assertDispatchedTimes(MinecraftPlayerUpdated::class, 3);
    foreach ([$blocker, $blockerAlt, $blocked] as $player) {
        Event::assertDispatched(MinecraftPlayerUpdated::class, fn ($event) => $event->player->is($player));
    }
});

it('does not allow blocking staff', function () {
    $blocker = SocialPlayers::linked();
    $staff = SocialPlayers::linked($this->staffAccount());

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks", [
            'target_uuid' => $staff->uuid,
        ])
        ->assertForbidden()
        ->assertJsonPath('id', 'cannot_block_staff');

    $this->assertDatabaseCount('account_blocks', 0);
    Event::assertNotDispatched(MinecraftPlayerUpdated::class);
});

it('requires the blocker to have a PCB account', function () {
    $blocker = SocialPlayers::unlinked();
    $blocked = SocialPlayers::linked();

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks", [
            'target_uuid' => $blocked->uuid,
        ])
        ->assertForbidden()
        ->assertJsonPath('id', 'account_required');
});

it('requires the target to have a PCB account', function () {
    $blocker = SocialPlayers::linked();
    $blocked = SocialPlayers::unlinked();

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks", [
            'target_uuid' => $blocked->uuid,
        ])
        ->assertNotFound()
        ->assertJsonPath('id', 'target_account_required');
});

it('rejects a target that has never joined', function () {
    $blocker = SocialPlayers::linked();

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks", [
            'target_uuid' => MinecraftUUID::random()->trimmed(),
        ])
        ->assertNotFound()
        ->assertJsonPath('id', 'target_not_found');
});

it('does not allow blocking yourself or your own alt account', function () {
    $blocker = SocialPlayers::linked();
    $alt = SocialPlayers::linked($blocker->account);

    foreach ([$blocker, $alt] as $target) {
        $this->withServerToken()
            ->postJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks", [
                'target_uuid' => $target->uuid,
            ])
            ->assertConflict()
            ->assertJsonPath('id', 'cannot_target_self');
    }
});

it('rejects blocking the same player twice', function () {
    $blocker = SocialPlayers::linked();
    $blocked = SocialPlayers::linked();
    AccountBlock::factory()->create([
        'blocker_account_id' => $blocker->account_id,
        'blocked_account_id' => $blocked->account_id,
    ]);

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks", [
            'target_uuid' => $blocked->uuid,
        ])
        ->assertConflict()
        ->assertJsonPath('id', 'already_blocked');

    $this->assertDatabaseCount('account_blocks', 1);
});

it('validates the target UUID', function () {
    $blocker = SocialPlayers::linked();

    $this->withServerToken()
        ->postJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks", [
            'target_uuid' => 'not-a-uuid',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['target_uuid' => 'not-a-uuid is not a valid Minecraft UUID']);

    $this->assertDatabaseCount('account_blocks', 0);
    Event::assertNotDispatched(MinecraftPlayerUpdated::class);
});

it('unblocks a player and tells servers to re-sync both players', function () {
    $blocker = SocialPlayers::linked();
    $blocked = SocialPlayers::linked();
    AccountBlock::factory()->create([
        'blocker_account_id' => $blocker->account_id,
        'blocked_account_id' => $blocked->account_id,
    ]);

    $this->withServerToken()
        ->deleteJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks/{$blocked->uuid}")
        ->assertOk();

    $this->assertDatabaseCount('account_blocks', 0);
    Event::assertDispatchedTimes(MinecraftPlayerUpdated::class, 2);
    foreach ([$blocker, $blocked] as $player) {
        Event::assertDispatched(MinecraftPlayerUpdated::class, fn ($event) => $event->player->is($player));
    }
});

it('cannot remove a block made by the other player', function () {
    $blocker = SocialPlayers::linked();
    $blocked = SocialPlayers::linked();
    AccountBlock::factory()->create([
        'blocker_account_id' => $blocker->account_id,
        'blocked_account_id' => $blocked->account_id,
    ]);

    $this->withServerToken()
        ->deleteJson("http://api.localhost/v3/players/{$blocked->uuid}/blocks/{$blocker->uuid}")
        ->assertNotFound()
        ->assertJsonPath('id', 'not_blocked');

    $this->assertDatabaseCount('account_blocks', 1);
    Event::assertNotDispatched(MinecraftPlayerUpdated::class);
});

it('lists blocked players', function () {
    $blocker = SocialPlayers::linked();
    $blocked = SocialPlayers::linked();
    $blockedBy = SocialPlayers::linked();
    AccountBlock::factory()->create([
        'blocker_account_id' => $blocker->account_id,
        'blocked_account_id' => $blocked->account_id,
    ]);
    // Blocks made *against* this player are not listed
    AccountBlock::factory()->create([
        'blocker_account_id' => $blockedBy->account_id,
        'blocked_account_id' => $blocker->account_id,
    ]);

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/players/{$blocker->uuid}/blocks")
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', $blocked->alias);
});
