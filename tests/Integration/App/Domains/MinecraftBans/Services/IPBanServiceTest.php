<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Data\CreateIPBan;
use App\Domains\MinecraftBans\Data\DeleteIPBan;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Domains\MinecraftBans\Exceptions\AlreadyBannedException;
use App\Domains\MinecraftBans\Exceptions\BanNotFoundException;
use App\Domains\MinecraftBans\Services\IPBanService;
use App\Domains\MinecraftEventBus\Events\IpAddressBanned;
use App\Models\GameIPBan;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Facades\Event;

describe('find', function () {
    it('finds only the active ban for an IP address', function () {
        GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->inactive()->create(['ip_address' => '192.0.2.1']);
        $activeBan = GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create(['ip_address' => '192.0.2.1']);
        GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create(['ip_address' => '192.0.2.2']);

        expect(app(IPBanService::class)->find('192.0.2.1')->is($activeBan))->toBeTrue();
    });

    it('returns null when the IP address has only lifted bans', function () {
        GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->inactive()->create(['ip_address' => '192.0.2.1']);

        expect(app(IPBanService::class)->find('192.0.2.1'))->toBeNull();
    });
});

describe('create', function () {
    it('creates an IP ban for a new banner and notifies servers', function () {
        $bannerUuid = MinecraftUUID::random();
        Event::fake([IpAddressBanned::class]);

        $ban = app(IPBanService::class)->create(new CreateIPBan(
            ip: '192.0.2.1',
            reason: 'Alt accounts',
            bannerUuid: $bannerUuid,
            bannerAlias: 'Moderator',
        ));

        $banner = MinecraftPlayer::whereUuid($bannerUuid)->sole();
        expect($banner->alias)->toBe('Moderator');
        $this->assertDatabaseHas(GameIPBan::tableName(), [
            'id' => $ban->id,
            'ip_address' => '192.0.2.1',
            'reason' => 'Alt accounts',
            'banner_player_id' => $banner->id,
            'unbanned_at' => null,
        ]);
        Event::assertDispatched(IpAddressBanned::class, fn (IpAddressBanned $event) => $event->ban->is($ban));
    });

    it('allows a new ban for an IP address whose earlier ban was lifted', function () {
        GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->inactive()->create(['ip_address' => '192.0.2.1']);
        Event::fake([IpAddressBanned::class]);

        app(IPBanService::class)->create(new CreateIPBan('192.0.2.1', 'Again', MinecraftUUID::random(), 'Moderator'));

        $this->assertDatabaseCount(GameIPBan::tableName(), 2);
    });

    it('refuses a second active ban for the same IP address', function () {
        GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create(['ip_address' => '192.0.2.1']);
        Event::fake([IpAddressBanned::class]);

        expect(fn () => app(IPBanService::class)->create(new CreateIPBan('192.0.2.1', 'Again', MinecraftUUID::random(), 'Moderator')))
            ->toThrow(AlreadyBannedException::class, 'IP address already banned (192.0.2.1)');

        $this->assertDatabaseCount(GameIPBan::tableName(), 1);
        Event::assertNotDispatched(IpAddressBanned::class);
    });
});

describe('delete', function () {
    it('lifts the active ban and records the unbanner', function () {
        $this->travelTo('2026-03-01 12:00:00');
        $ban = GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create(['ip_address' => '192.0.2.1']);
        $unbanner = MinecraftPlayer::factory()->create();

        $lifted = app(IPBanService::class)->delete(new DeleteIPBan(
            ip: '192.0.2.1',
            unbannerUuid: new MinecraftUUID($unbanner->uuid),
            unbanType: UnbanType::MANUAL,
        ));

        expect($lifted->is($ban))->toBeTrue()
            ->and($lifted->unbanned_at->toDateTimeString())->toBe('2026-03-01 12:00:00')
            ->and($lifted->unbanner_player_id)->toBe($unbanner->id)
            ->and($lifted->unban_type)->toBe(UnbanType::MANUAL->value);
    });

    it('throws a ban not found exception that renders a 400 when no ban is active', function () {
        GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->inactive()->create(['ip_address' => '192.0.2.1']);

        try {
            app(IPBanService::class)->delete(new DeleteIPBan('192.0.2.1', MinecraftUUID::random(), UnbanType::MANUAL));
            $this->fail('Expected a ban not found exception.');
        } catch (BanNotFoundException $exception) {
            $response = $this->createTestResponse($exception->render(request()), request());

            $response->assertBadRequest()
                ->assertExactJson(['id' => 'ban_not_found', 'message' => 'Existing ban not found']);
        }
    });
});
