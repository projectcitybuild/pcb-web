<?php

use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\Perks\Data\PerkGrantSource;
use App\Domains\Perks\UseCases\GrantPerk;
use App\Domains\Perks\UseCases\RevokePerk;
use App\Models\Account;
use App\Models\Perk;
use App\Models\PerkGrant;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->travelTo('2026-05-10 12:00:00');
    $this->account = Account::factory()->create();
    $this->grantMonth = fn (Perk $perk): PerkGrant => app(GrantPerk::class)->execute(
        account: $this->account,
        perk: $perk,
        source: PerkGrantSource::STAFF,
        months: 1,
    );
    $this->period = fn (PerkGrant $grant): array => [
        $grant->refresh()->starts_at->toDateTimeString(),
        $grant->expires_at->toDateTimeString(),
    ];
});

it('revokes a grant and announces the change', function () {
    $grant = PerkGrant::factory()->for($this->account)->create();
    Event::fake([EntitlementsChanged::class]);

    app(RevokePerk::class)->execute($grant, 'Refunded');

    expect($grant->refresh()->revoked_at->toDateTimeString())->toBe('2026-05-10 12:00:00')
        ->and($grant->revoke_reason)->toBe('Refunded');
    Event::assertDispatched(
        EntitlementsChanged::class,
        fn (EntitlementsChanged $event): bool => $event->accountId === $this->account->id,
    );
});

it('leaves an already revoked grant unchanged', function () {
    $grant = PerkGrant::factory()->for($this->account)->revoked()->create();
    $this->travel(1)->days();
    Event::fake([EntitlementsChanged::class]);

    app(RevokePerk::class)->execute($grant, 'Disputed');

    expect($grant->refresh()->revoked_at->toDateTimeString())->toBe('2026-05-10 12:00:00')
        ->and($grant->revoke_reason)->toBe('Refunded');
    Event::assertNotDispatched(EntitlementsChanged::class);
});

it('starts later grants now when the current grant of an extending perk is revoked', function () {
    $perk = Perk::factory()->create();
    $current = ($this->grantMonth)($perk);
    $second = ($this->grantMonth)($perk);
    $third = ($this->grantMonth)($perk);
    $this->travelTo('2026-05-20 12:00:00');

    app(RevokePerk::class)->execute($current, 'Refunded');

    // The second grant lasted 30 days (10 June to 10 July) and the third 31 days (10 July to 10 August)
    expect(($this->period)($second))->toBe(['2026-05-20 12:00:00', '2026-06-19 12:00:00'])
        ->and(($this->period)($third))->toBe(['2026-06-19 12:00:00', '2026-07-20 12:00:00']);
});

it('only moves the grants after a revoked future grant', function () {
    $perk = Perk::factory()->create();
    $current = ($this->grantMonth)($perk);
    $second = ($this->grantMonth)($perk);
    $third = ($this->grantMonth)($perk);

    app(RevokePerk::class)->execute($second, 'Refunded');

    expect(($this->period)($current))->toBe(['2026-05-10 12:00:00', '2026-06-10 12:00:00'])
        ->and(($this->period)($third))->toBe(['2026-06-10 12:00:00', '2026-07-11 12:00:00']);
});

it('does not move other grants when a stackable grant is revoked', function () {
    $perk = Perk::factory()->stackable()->create();
    $first = ($this->grantMonth)($perk);
    $second = ($this->grantMonth)($perk);

    app(RevokePerk::class)->execute($first, 'Refunded');

    expect(($this->period)($second))->toBe(['2026-05-10 12:00:00', '2026-06-10 12:00:00']);
});
