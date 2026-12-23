<?php

use App\Core\Data\Exceptions\NotImplementedException;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBanAppeals\Data\BanAppealStatus;
use App\Domains\MinecraftBanAppeals\Exceptions\AppealAlreadyDecidedException;
use App\Domains\MinecraftBanAppeals\Exceptions\NoPlayerForActionException;
use App\Domains\MinecraftBanAppeals\UseCases\UpdateBanAppeal;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Domains\MinecraftBans\Exceptions\BanNotFoundException;
use App\Models\Account;
use App\Models\BanAppeal;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use App\Models\Server;
use Illuminate\Support\Facades\DB;

it('does not support converting a ban to a tempban yet', function () {
    $decider = Account::factory()->create();
    MinecraftPlayer::factory()->for($decider)->create();
    $banAppeal = BanAppeal::factory()->create();

    expect(fn () => app(UpdateBanAppeal::class)->execute(
        banAppeal: $banAppeal,
        decidingAccount: $decider,
        decisionNote: 'Reduced',
        status: BanAppealStatus::ACCEPTED_TEMPBAN,
    ))->toThrow(NotImplementedException::class);

    expect($banAppeal->refresh()->status)->toBe(BanAppealStatus::PENDING);
});

it('refuses a decider without a linked Minecraft account', function () {
    $decider = Account::factory()->create();
    $banAppeal = BanAppeal::factory()->create();

    expect(fn () => app(UpdateBanAppeal::class)->execute(
        banAppeal: $banAppeal,
        decidingAccount: $decider,
        decisionNote: 'Denied',
        status: BanAppealStatus::DENIED,
    ))->toThrow(NoPlayerForActionException::class);

    expect($banAppeal->refresh())
        ->status->toBe(BanAppealStatus::PENDING)
        ->decision_note->toBeNull();
});

it('refuses to decide an appeal that is no longer pending', function (string $state) {
    $decider = Account::factory()->create();
    MinecraftPlayer::factory()->for($decider)->create();
    $banAppeal = BanAppeal::factory()->{$state}()->create(['decision_note' => 'Original']);

    expect(fn () => app(UpdateBanAppeal::class)->execute(
        banAppeal: $banAppeal,
        decidingAccount: $decider,
        decisionNote: 'Overwrite',
        status: BanAppealStatus::DENIED,
    ))->toThrow(AppealAlreadyDecidedException::class);

    expect($banAppeal->refresh()->decision_note)->toBe('Original');
})->with(['denied', 'unbanned', 'tempBanned']);

it('rolls back the appeal decision when unbanning the player fails', function () {
    $decider = Account::factory()->create();
    MinecraftPlayer::factory()->for($decider)->create();
    $ban = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();
    $banAppeal = BanAppeal::factory()->create(['game_ban_id' => $ban->id]);
    GamePlayerBan::updating(fn () => throw new RuntimeException('Write failed'));

    expect(fn () => app(UpdateBanAppeal::class)->execute(
        banAppeal: $banAppeal,
        decidingAccount: $decider,
        decisionNote: 'Unbanned',
        status: BanAppealStatus::ACCEPTED_UNBAN,
    ))->toThrow(RuntimeException::class, 'Write failed');

    $this->assertDatabaseHas(BanAppeal::class, [
        'id' => $banAppeal->id,
        'status' => BanAppealStatus::PENDING->value,
        'decision_note' => null,
        'decided_at' => null,
    ]);
});

it('refuses to accept an unban when the appeal has no ban in force', function (Closure $makeBanId) {
    $decider = Account::factory()->create();
    MinecraftPlayer::factory()->for($decider)->create();
    $banAppeal = BanAppeal::factory()->create(['game_ban_id' => $makeBanId()]);

    expect(fn () => app(UpdateBanAppeal::class)->execute(
        banAppeal: $banAppeal,
        decidingAccount: $decider,
        decisionNote: 'Unbanned',
        status: BanAppealStatus::ACCEPTED_UNBAN,
    ))->toThrow(BanNotFoundException::class);

    expect($banAppeal->refresh())
        ->status->toBe(BanAppealStatus::PENDING)
        ->decided_at->toBeNull();
    expect(DB::transactionLevel())->toBe(1);
})->with([
    'no ban chosen' => [fn () => null],
    'ban already lifted' => [fn () => GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create([
        'unbanned_at' => now()->subDay(),
        'unban_type' => UnbanType::MANUAL->value,
    ])->id],
]);

it('records the player as unbanned in the ban state of every server', function () {
    $decider = Account::factory()->create();
    $deciderPlayer = MinecraftPlayer::factory()->for($decider)->create();
    $ban = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();
    $banAppeal = BanAppeal::factory()->create(['game_ban_id' => $ban->id]);
    $server = Server::factory()->create();
    DB::table('minecraft_server_ban_states')->insert([
        'server_id' => $server->id,
        'banned_uuid' => (new MinecraftUUID($ban->bannedPlayer->uuid))->full(),
        'state_version' => 2,
        'is_banned' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    app(UpdateBanAppeal::class)->execute(
        banAppeal: $banAppeal,
        decidingAccount: $decider,
        decisionNote: 'Unbanned',
        status: BanAppealStatus::ACCEPTED_UNBAN,
    );

    expect($ban->refresh())
        ->unban_type->toBe(UnbanType::APPEALED)
        ->unbanner_player_id->toBe($deciderPlayer->id);
    expect($banAppeal->status)->toBe(BanAppealStatus::ACCEPTED_UNBAN);
    $state = DB::table('minecraft_server_ban_states')->where('server_id', $server->id)->sole();
    expect((bool) $state->is_banned)->toBeFalse()
        ->and($state->state_version)->toBeGreaterThan(2);
});

it('refuses a decision when another reviewer decided the appeal after it was loaded', function () {
    $decider = Account::factory()->create();
    MinecraftPlayer::factory()->for($decider)->create();
    $ban = GamePlayerBan::factory()->bannedPlayer(MinecraftPlayer::factory())->create();
    $banAppeal = BanAppeal::factory()->create(['game_ban_id' => $ban->id]);
    BanAppeal::whereKey($banAppeal->id)->update([
        'status' => BanAppealStatus::DENIED->value,
        'decision_note' => 'Original',
    ]);

    expect(fn () => app(UpdateBanAppeal::class)->execute(
        banAppeal: $banAppeal,
        decidingAccount: $decider,
        decisionNote: 'Unbanned',
        status: BanAppealStatus::ACCEPTED_UNBAN,
    ))->toThrow(AppealAlreadyDecidedException::class);

    expect($banAppeal->refresh()->decision_note)->toBe('Original')
        ->and($ban->refresh()->unbanned_at)->toBeNull();
});
