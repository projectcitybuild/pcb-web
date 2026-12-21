<?php

use App\Core\Data\Exceptions\NotImplementedException;
use App\Domains\BanAppeals\Data\BanAppealStatus;
use App\Domains\BanAppeals\Exceptions\AppealAlreadyDecidedException;
use App\Domains\BanAppeals\Exceptions\NoPlayerForActionException;
use App\Domains\BanAppeals\UseCases\UpdateBanAppeal;
use App\Models\Account;
use App\Models\BanAppeal;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;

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
