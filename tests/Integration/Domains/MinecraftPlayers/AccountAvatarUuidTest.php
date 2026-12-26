<?php

use App\Domains\MinecraftPlayers\AccountAvatarUuid;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\DB;

function countAvatarQueriesDuring(Closure $callback): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    DB::disableQueryLog();

    return count(DB::getQueryLog());
}

it('caches the avatar lookup so repeated reads do not query', function () {
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);
    $avatars = app(AccountAvatarUuid::class);

    expect($avatars->forAccount($account))->toBe($player->uuid);

    $queries = countAvatarQueriesDuring(fn () => expect($avatars->forAccount($account))->toBe($player->uuid));

    expect($queries)->toBe(0);
});

it('caches accounts with no linked player instead of querying every time', function () {
    $account = Account::factory()->create();
    $avatars = app(AccountAvatarUuid::class);

    expect($avatars->forAccount($account))->toBeNull();

    $queries = countAvatarQueriesDuring(fn () => expect($avatars->forAccount($account))->toBeNull());

    expect($queries)->toBe(0);
});

it('refreshes the avatar when a player is linked to the account', function () {
    $account = Account::factory()->create();
    $avatars = app(AccountAvatarUuid::class);
    expect($avatars->forAccount($account))->toBeNull();

    $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);

    expect($avatars->forAccount($account))->toBe($player->uuid);
});

it('refreshes the avatar when the linked player changes uuid', function () {
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);
    $avatars = app(AccountAvatarUuid::class);
    expect($avatars->forAccount($account))->toBe($player->uuid);

    $player->update(['uuid' => MinecraftPlayer::factory()->make()->uuid]);

    expect($avatars->forAccount($account))->toBe($player->fresh()->uuid);
});

it('refreshes both accounts when a player is moved between them', function () {
    $previousAccount = Account::factory()->create();
    $newAccount = Account::factory()->create();
    $player = MinecraftPlayer::factory()->create(['account_id' => $previousAccount->id]);
    $avatars = app(AccountAvatarUuid::class);
    expect($avatars->forAccount($previousAccount))->toBe($player->uuid)
        ->and($avatars->forAccount($newAccount))->toBeNull();

    $player->update(['account_id' => $newAccount->id]);

    expect($avatars->forAccount($previousAccount))->toBeNull()
        ->and($avatars->forAccount($newAccount))->toBe($player->uuid);
});

it('clears the avatar when the linked player is deleted', function () {
    $account = Account::factory()->create();
    $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);
    $avatars = app(AccountAvatarUuid::class);
    expect($avatars->forAccount($account))->toBe($player->uuid);

    $player->delete();

    expect($avatars->forAccount($account))->toBeNull();
});

it('picks up changes made without model events once the cache entry expires', function () {
    $this->travelTo('2026-11-15 12:00:00');
    $account = Account::factory()->create();
    $avatars = app(AccountAvatarUuid::class);
    expect($avatars->forAccount($account))->toBeNull();
    $player = MinecraftPlayer::factory()->create();
    MinecraftPlayer::query()->whereKey($player->getKey())->update(['account_id' => $account->id]);

    $this->travelTo('2026-11-15 12:04:59');
    $beforeExpiry = $avatars->forAccount($account);
    $this->travelTo('2026-11-15 12:05:01');
    $afterExpiry = $avatars->forAccount($account);

    expect($beforeExpiry)->toBeNull()
        ->and($afterExpiry)->toBe($player->uuid);
});
