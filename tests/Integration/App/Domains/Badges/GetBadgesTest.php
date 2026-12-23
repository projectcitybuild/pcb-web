<?php

use App\Domains\Badges\UseCases\GetBadges;
use App\Models\Account;
use App\Models\Badge;
use App\Models\MinecraftPlayer;

it('returns no badges for a player without an account', function () {
    $player = MinecraftPlayer::factory()->create(['account_id' => null]);

    $badges = app(GetBadges::class)->execute($player);

    expect($badges)->toBeEmpty();
});

it('returns the account badges followed by an account age badge', function () {
    $this->travelTo('2026-07-01 00:00:00');
    $account = Account::factory()->create(['created_at' => '2025-01-01 00:00:00']);
    $badge = Badge::factory()->create(['display_name' => 'Veteran']);
    $account->badges()->attach($badge->id);
    $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);

    $badges = app(GetBadges::class)->execute($player);

    expect($badges->pluck('display_name')->all())->toBe([
        'Veteran',
        '1.50 years on PCB',
    ])
        ->and($badges->last()->unicode_icon)->toBe('⌚');
});

it('shows a brand new account as zero years old', function () {
    $this->travelTo('2026-07-01 00:00:00');
    $account = Account::factory()->create(['created_at' => '2026-07-01 00:00:00']);
    $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);

    $badges = app(GetBadges::class)->execute($player);

    expect($badges->pluck('display_name')->all())->toBe(['0.00 years on PCB']);
});

it('adds a single age badge without changing the account badges when called again', function () {
    $account = Account::factory()->create();
    $account->badges()->attach(Badge::factory()->create()->id);
    $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);

    app(GetBadges::class)->execute($player);
    $badges = app(GetBadges::class)->execute($player);

    expect($badges)->toHaveCount(2)
        ->and($player->account->badges)->toHaveCount(1);
});
