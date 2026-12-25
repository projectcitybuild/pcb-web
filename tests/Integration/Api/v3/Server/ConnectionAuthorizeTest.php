<?php

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Models\Account;
use App\Models\AccountBlock;
use App\Models\AccountFriendRequest;
use App\Models\Badge;
use App\Models\Cosmetic;
use App\Models\Donation;
use App\Models\DonationPerk;
use App\Models\DonationTier;
use App\Models\Event;
use App\Models\GameIPBan;
use App\Models\GamePlayerBan;
use App\Models\Milestone;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftPlayerIp;
use App\Models\MinecraftPlayerLoadout;
use App\Models\Perk;
use App\Models\PerkGrant;
use App\Models\PlayerOpElevation;
use App\Models\Role;
use App\Models\Trophy;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\Support\SocialPlayers;

it('rejects requests without a server token', function () {
    $uuid = MinecraftUUID::random()->trimmed();

    $this->postJson('http://api.localhost/v3/server/connection/authorize', [
        'uuid' => $uuid,
    ])->assertUnauthorized();

    $this->assertDatabaseMissing(MinecraftPlayer::tableName(), ['uuid' => $uuid]);
});

it('rejects an invalid Minecraft UUID with 422', function () {
    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/authorize', [
            'uuid' => 'invalid',
        ])
        ->assertInvalid(['uuid']);
});

it('creates new player', function () {
    $this->freezeTime(function ($now) {
        $now->setMicroseconds(0);
        $uuid = MinecraftUUID::random()->trimmed();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $uuid,
                'alias' => 'foo',
            ])
            ->assertJson(fn (AssertableJson $json) => $json
                ->where('bans', null)
                ->has('player.player', fn (AssertableJson $json) => $json
                    ->where('uuid', $uuid)
                    ->where('alias', 'foo')
                    ->where('connection_flagged', false)
                    ->where('last_connected_at', $now->toISOString())
                    ->where('created_at', $now->toISOString())
                    ->where('updated_at', $now->toISOString())
                    ->etc()
                )
                ->where('player.player.last_seen_at', null) // null for first-time joiners
                ->where('player.account', null)
                ->where('player.roles', [])
                ->where('player.badges', [])
                ->where('player.trophies', [])
                ->where('player.milestones', [])
                ->etc()
            );
    });
});

describe('existing player', function () {
    it('includes the connection flag in permitted authorization data', function () {
        $player = MinecraftPlayer::factory()->create(['connection_flagged' => true]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
            ])
            ->assertJsonPath('player.player.connection_flagged', true);
    });

    it('returns data for member', function () {
        $this->freezeTime(function ($now) {
            $now->setMicroseconds(0);
            $role = Role::factory()->member()->create();
            $account = Account::factory()->create();
            $player = MinecraftPlayer::factory()->for($account)->create();

            $this->withServerToken()
                ->postJson('http://api.localhost/v3/server/connection/authorize', [
                    'uuid' => $player->uuid,
                    'alias' => $player->alias,
                ])
                ->assertJson(fn (AssertableJson $json) => $json
                    ->where('bans', null)
                    ->whereContains('player.player', [
                        'account_id' => $account->id,
                        'uuid' => $player->uuid,
                        'alias' => $player->alias,
                        'nickname' => $player->nickname,
                        'last_seen_at' => $now->toISOString(),
                        'last_connected_at' => $now->toISOString(),
                        'created_at' => $now->toISOString(),
                        'updated_at' => $now->toISOString(),
                    ])
                    ->whereContains('player.account', [
                        'account_id' => $account->id,
                    ])
                    ->whereContains('player.roles.0', [
                        'id' => $role->id,
                    ])
                    ->etc()
                );
        });
    });

    it('updates alias', function () {
        $this->freezeTime(function ($now) {
            $now->setMicroseconds(0);
            $account = Account::factory()->create();
            $player = MinecraftPlayer::factory()->for($account)->create();

            $this->withServerToken()
                ->postJson('http://api.localhost/v3/server/connection/authorize', [
                    'uuid' => $player->uuid,
                    'alias' => 'updated',
                ])
                ->assertJson(fn (AssertableJson $json) => $json
                    ->where('player.player.alias', 'updated')
                    ->etc()
                );
        });
    });

    it('updates last_connected_at', function () {
        $this->freezeTime(function ($now) {
            $now->setMicroseconds(0);

            $prev = now()->subWeek()->setMicroseconds(0);
            $player = MinecraftPlayer::factory()->create(['last_connected_at' => $prev]);
            expect($player->last_connected_at)->toEqual($prev);

            $this->withServerToken()
                ->postJson('http://api.localhost/v3/server/connection/authorize', [
                    'uuid' => $player->uuid,
                ])
                ->assertOk();

            $player->refresh();
            expect($player->last_connected_at)->toEqual($now);
        });
    });

    it('updates last_seen_at for a returning player who is not banned', function () {
        $this->travelTo('2026-12-21 10:00:00');
        $player = MinecraftPlayer::factory()->create(['last_seen_at' => '2026-12-14 10:00:00']);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
            ])
            ->assertOk();

        expect($player->refresh()->last_seen_at->toDateTimeString())->toBe('2026-12-21 10:00:00');
    });

    it('does not update last_seen_at for a banned player but still records the connection attempt', function () {
        $this->travelTo('2026-12-21 10:00:00');
        $player = MinecraftPlayer::factory()->create([
            'last_seen_at' => '2026-12-14 10:00:00',
            'last_connected_at' => '2026-12-14 09:00:00',
        ]);
        GamePlayerBan::factory()->bannedPlayer($player)->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
                'ip' => '203.0.113.10',
            ])
            ->assertOk()
            ->assertJsonPath('player', null);

        $player->refresh();
        expect($player->last_seen_at->toDateTimeString())->toBe('2026-12-14 10:00:00')
            ->and($player->last_connected_at->toDateTimeString())->toBe('2026-12-21 10:00:00');
        $this->assertDatabaseHas(MinecraftPlayerIp::tableName(), [
            'player_id' => $player->id,
            'ip' => '203.0.113.10',
            'times_connected' => 1,
        ]);
    });

    it('adds permission groups and nodes without changing the fields that older plugins read', function () {
        $this->travelTo('2026-05-10 12:00:00');
        $account = Account::factory()->create();
        $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);
        $builder = Role::factory()->create(['minecraft_name' => 'builder', 'role_type' => 'build', 'display_priority' => 2]);
        $copper = Role::factory()->create(['minecraft_name' => 'copper_tier', 'role_type' => 'donor', 'display_priority' => 1]);
        $account->roles()->attach($builder);
        DonationPerk::factory()
            ->for($account)
            ->for(Donation::factory()->for($account))
            ->for(DonationTier::factory()->for($copper))
            ->create(['expires_at' => '2026-06-10 12:00:00']);
        $perk = Perk::factory()->create();
        $perk->permissions()->create(['node' => 'pcbridge.build.nightvision']);
        PerkGrant::factory()->for($account)->for($perk)->create();

        $response = $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', ['uuid' => $player->uuid])
            ->assertOk();

        $roleFields = ['id', 'name', 'minecraft_name', 'minecraft_hover_text', 'minecraft_display_name', 'role_type', 'display_priority'];
        $response
            ->assertJsonStructure(['bans', 'player' => ['account', 'player', 'roles', 'badges', 'elevation', 'social']])
            ->assertJsonCount(2, 'player.roles')
            ->assertJsonPath('player.permission_groups', [
                ['name' => 'builder', 'expires_at' => null],
                ['name' => 'copper_tier', 'expires_at' => '2026-06-10T12:00:00+00:00'],
            ])
            ->assertJsonPath('player.permission_nodes', [
                ['node' => 'pcbridge.build.nightvision', 'expires_at' => null],
            ]);
        expect($response->json('player.roles.0'))->toMatchArray($builder->refresh()->only($roleFields))
            ->and($response->json('player.roles.1'))->toMatchArray($copper->refresh()->only($roleFields));
    });

    it('contains no permission groups or nodes for a player without an account', function () {
        $player = MinecraftPlayer::factory()->create(['account_id' => null]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', ['uuid' => $player->uuid])
            ->assertOk()
            ->assertJsonPath('player.roles', [])
            ->assertJsonPath('player.permission_groups', [])
            ->assertJsonPath('player.permission_nodes', [])
            ->assertJsonPath('player.cosmetics', [])
            ->assertJsonPath('player.loadout', null);
    });

    it('contains the cosmetics of the account and the loadout of the player', function () {
        $account = Account::factory()->create();
        $player = MinecraftPlayer::factory()->create(['account_id' => $account->id]);
        $perk = Perk::factory()->create();
        $perk->cosmetics()->attach(Cosmetic::where('key', 'trail.flame')->sole());
        PerkGrant::factory()->for($account)->for($perk)->create();
        MinecraftPlayerLoadout::factory()->for($player, 'player')->create([
            'cosmetic_ids' => ['trail.flame', 'pet.cat'],
            'changed_at' => '2026-05-10 11:00:00.123',
        ]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', ['uuid' => $player->uuid])
            ->assertOk()
            ->assertJsonPath('player.cosmetics', [['id' => 'trail.flame', 'expires_at' => null]])
            ->assertJsonPath('player.loadout', [
                'cosmetic_ids' => ['trail.flame', 'pet.cat'],
                'changed_at' => '2026-05-10T11:00:00.123Z',
            ]);
    });

    it('contains non-member roles', function () {
        $role = Role::factory()->create();

        $account = Account::factory()->create();
        $account->roles()->sync($role);

        $player = MinecraftPlayer::factory()->create([
            'account_id' => $account->id,
        ]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
            ])
            ->assertJson(fn (AssertableJson $json) => $json
                ->count('player.roles', 1)
                ->has('player.roles', 1, fn (AssertableJson $json) => $json
                    ->where('id', $role->id)
                    ->where('role_type', $role->role_type)
                    ->where('minecraft_name', $role->minecraft_name)
                    ->where('minecraft_display_name', $role->minecraft_display_name)
                    ->where('minecraft_hover_text', $role->minecraft_hover_text)
                    ->etc()
                )
                ->etc()
            );
    });

    it('contains role + donor tiers', function () {
        $role = Role::factory()->create();
        $account = Account::factory()->create();
        $account->roles()->sync($role);
        $player = MinecraftPlayer::factory()->for($account)->create();

        $donorTierRole = Role::factory()->create();
        $donorTier = DonationTier::factory()->for($donorTierRole)->create();
        $donation = Donation::factory()->create();

        DonationPerk::factory()
            ->notExpired()
            ->for($donation)
            ->for($donorTier)
            ->for($account)
            ->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
            ])
            ->assertJson(fn (AssertableJson $json) => $json
                ->count('player.roles', 2)
                ->has('player.roles.0', fn (AssertableJson $json) => $json
                    ->where('id', $role->id)
                    ->where('role_type', $role->role_type)
                    ->where('minecraft_name', $role->minecraft_name)
                    ->where('minecraft_display_name', $role->minecraft_display_name)
                    ->where('minecraft_hover_text', $role->minecraft_hover_text)
                    ->etc()
                )
                ->has('player.roles.1', fn (AssertableJson $json) => $json
                    ->where('id', $donorTierRole->id)
                    ->where('role_type', $donorTierRole->role_type)
                    ->where('minecraft_name', $donorTierRole->minecraft_name)
                    ->where('minecraft_display_name', $donorTierRole->minecraft_display_name)
                    ->where('minecraft_hover_text', $donorTierRole->minecraft_hover_text)
                    ->etc()
                )
                ->etc()
            );
    });

    it('contains default role + donor tiers', function () {
        $role = Role::factory()->member()->create();
        $account = Account::factory()->create();
        $player = MinecraftPlayer::factory()->for($account)->create();

        $donorTierRole = Role::factory()->create();
        $donorTier = DonationTier::factory()->for($donorTierRole)->create();
        $donation = Donation::factory()->create();

        DonationPerk::factory()
            ->notExpired()
            ->for($donation)
            ->for($donorTier)
            ->for($account)
            ->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
            ])
            ->assertJson(fn (AssertableJson $json) => $json
                ->count('player.roles', 2)
                ->has('player.roles.0', fn (AssertableJson $json) => $json
                    ->where('id', $role->id)
                    ->where('role_type', $role->role_type)
                    ->where('minecraft_name', $role->minecraft_name)
                    ->where('minecraft_display_name', $role->minecraft_display_name)
                    ->where('minecraft_hover_text', $role->minecraft_hover_text)
                    ->etc()
                )
                ->has('player.roles.1', fn (AssertableJson $json) => $json
                    ->where('id', $donorTierRole->id)
                    ->where('role_type', $donorTierRole->role_type)
                    ->where('minecraft_name', $donorTierRole->minecraft_name)
                    ->where('minecraft_display_name', $donorTierRole->minecraft_display_name)
                    ->where('minecraft_hover_text', $donorTierRole->minecraft_hover_text)
                    ->etc()
                )
                ->etc()
            );
    });

    it('contains badges', function () {
        $badge = Badge::factory()->create();
        $account = Account::factory()->create();
        $account->badges()->sync($badge);

        $player = MinecraftPlayer::factory()->create([
            'account_id' => $account->id,
        ]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
            ])
            ->assertJson(fn (AssertableJson $json) => $json
                ->count('player.badges', 2)
                ->has('player.badges.0', fn (AssertableJson $json) => $json
                    ->where('unicode_icon', $badge->unicode_icon)
                    ->where('display_name', $badge->display_name)
                )
                ->has('player.badges.1', fn (AssertableJson $json) => $json
                    ->where('unicode_icon', '⌚')
                    ->where('display_name', '0.00 years on PCB')
                    ->etc()
                )
                ->etc()
            );
    });

    it('contains the trophies of the account, newest first', function () {
        $account = Account::factory()->create();
        $player = MinecraftPlayer::factory()->for($account)->create();
        Trophy::factory()->for($account)->create([
            'event_id' => null,
            'event_name' => 'Old Contest',
            'placement' => null,
            'awarded_on' => '2020-01-01',
        ]);
        Trophy::factory()->for($account)
            ->for(Event::factory()->create(['title' => 'Build Contest']))
            ->create(['placement' => 1, 'awarded_on' => '2026-01-01']);
        Trophy::factory()->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', ['uuid' => $player->uuid])
            ->assertJsonPath('player.trophies', [
                ['event_title' => 'Build Contest', 'placement' => 1],
                ['event_title' => 'Old Contest', 'placement' => null],
            ]);
    });

    it('contains only the milestones that the account reached', function () {
        $account = Account::factory()->create();
        $player = MinecraftPlayer::factory()->for($account)->create();
        [$second, $first, $unreached] = [
            Milestone::factory()->create(['display_name' => '5 years', 'unicode_icon' => '✦', 'threshold' => 5]),
            Milestone::factory()->create(['display_name' => '1 year', 'unicode_icon' => '⌚', 'threshold' => 1]),
            Milestone::factory()->create(['threshold' => 10]),
        ];
        foreach ([$second, $first] as $milestone) {
            $account->milestones()->create(['milestone_id' => $milestone->id, 'reached_at' => now()]);
        }
        Account::factory()->create()->milestones()->create(['milestone_id' => $unreached->id, 'reached_at' => now()]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', ['uuid' => $player->uuid])
            ->assertJsonPath('player.milestones', [
                ['display_name' => '1 year', 'unicode_icon' => '⌚'],
                ['display_name' => '5 years', 'unicode_icon' => '✦'],
            ]);
    });

    it('contains active op elevation', function () {
        $account = Account::factory()->create();
        $player = MinecraftPlayer::factory()->create([
            'account_id' => $account->id,
        ]);
        $elevation = PlayerOpElevation::factory()->active()->create([
            'player_id' => $player->id,
        ]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
            ])
            ->assertJson(fn (AssertableJson $json) => $json
                ->whereContains('player.elevation', [
                    'id' => $elevation->id,
                    'reason' => $elevation->reason,
                    'started_at' => $elevation->started_at->toISOString(),
                    'ended_at' => $elevation->ended_at->toISOString(),
                ])
                ->etc()
            );
    });

    it('does not contain ended op elevation', function () {
        $account = Account::factory()->create();
        $player = MinecraftPlayer::factory()->create([
            'account_id' => $account->id,
        ]);
        PlayerOpElevation::factory()->ended()->create([
            'player_id' => $player->id,
        ]);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
            ])
            ->assertOk()
            ->assertJsonPath('player.elevation', null);
    });
});

describe('banned', function () {
    it('contains uuid ban', function () {
        $player = MinecraftPlayer::factory()->create();
        $ban = GamePlayerBan::factory()
            ->bannedPlayer($player)
            ->temporary()
            ->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
            ])
            ->assertJson(fn (AssertableJson $json) => $json
                ->has('bans.uuid', fn (AssertableJson $json) => $json
                    ->where('reason', $ban->reason)
                    ->where('expires_at', $ban->expires_at->toISOString())
                    ->where('created_at', $ban->created_at->toISOString())
                    ->where('updated_at', $ban->updated_at->toISOString())
                    ->etc()
                )
                ->where('player', null)
                ->etc()
            );
    });

    it('contains ip ban', function () {
        $player = MinecraftPlayer::factory()->create();

        $ban = GameIPBan::factory()
            ->bannedBy(MinecraftPlayer::factory())
            ->create(['ip_address' => '192.168.0.1']);

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
                'ip' => '192.168.0.1',
            ])
            ->assertJson(fn (AssertableJson $json) => $json
                ->has('bans.ip', fn (AssertableJson $json) => $json
                    ->where('ip_address', $ban->ip_address)
                    ->where('reason', $ban->reason)
                    ->where('created_at', $ban->created_at->toISOString())
                    ->where('updated_at', $ban->updated_at->toISOString())
                    ->etc()
                )
                ->where('player', null)
                ->etc()
            );
    });
});

describe('ip tracking', function () {
    it('creates ip record with times_connected = 1 on first connection', function () {
        $player = MinecraftPlayer::factory()->create();

        $this->withServerToken()
            ->postJson('http://api.localhost/v3/server/connection/authorize', [
                'uuid' => $player->uuid,
                'ip' => '127.0.0.1',
            ])
            ->assertOk();

        $this->assertDatabaseHas(MinecraftPlayerIp::tableName(), [
            'player_id' => $player->id,
            'ip' => '127.0.0.1',
            'times_connected' => 1,
        ]);
    });

    it('increments times_connected and updates updated_at using travel', function () {
        $this->freezeTime(function ($now) {
            $player = MinecraftPlayer::factory()->create();

            $payload = [
                'uuid' => $player->uuid,
                'ip' => '127.0.0.1',
            ];

            $this->withServerToken()
                ->postJson('http://api.localhost/v3/server/connection/authorize', $payload)
                ->assertOk();

            $this->assertDatabaseHas(MinecraftPlayerIp::tableName(), [
                'player_id' => $player->id,
                'ip' => '127.0.0.1',
                'times_connected' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $prev = $now->copy();
            $next = $now->copy()->addWeek();
            $this->travel(1)->week();

            $this->withServerToken()
                ->postJson('http://api.localhost/v3/server/connection/authorize', $payload)
                ->assertOk();

            $this->assertDatabaseHas(MinecraftPlayerIp::tableName(), [
                'player_id' => $player->id,
                'ip' => '127.0.0.1',
                'times_connected' => 2,
                'created_at' => $prev,
                'updated_at' => $next,
            ]);
        });
    });
});

it('returns players in a block relationship in either direction', function () {
    $player = SocialPlayers::linked();
    $blockedByPlayer = SocialPlayers::linked();
    $blockedByPlayerAlt = SocialPlayers::linked($blockedByPlayer->account);
    $blockedPlayer = SocialPlayers::linked();
    SocialPlayers::linked(); // unrelated
    AccountBlock::factory()->create([
        'blocker_account_id' => $player->account_id,
        'blocked_account_id' => $blockedByPlayer->account_id,
    ]);
    AccountBlock::factory()->create([
        'blocker_account_id' => $blockedPlayer->account_id,
        'blocked_account_id' => $player->account_id,
    ]);
    AccountFriendRequest::factory()->count(2)->create(['recipient_account_id' => $player->account_id]);
    AccountFriendRequest::factory()->expired()->create(['recipient_account_id' => $player->account_id]);

    $response = $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/authorize', [
            'uuid' => $player->uuid,
        ])
        ->assertOk();

    $expected = collect([$blockedByPlayer, $blockedByPlayerAlt, $blockedPlayer])
        ->map(fn ($p) => (new MinecraftUUID($p->uuid))->full())
        ->sort()->values()->all();

    expect(collect($response->json('player.social.blocked_uuids'))->sort()->values()->all())->toBe($expected)
        ->and($response->json('player.social.incoming_friend_requests'))->toBe(2);
});

it('does not send the email address of the account', function () {
    $account = Account::factory()->create(['email' => 'private-player@example.test']);
    $player = MinecraftPlayer::factory()->for($account)->create();

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/authorize', ['uuid' => $player->uuid])
        ->assertOk()
        ->assertJsonPath('player.account.id', $account->id)
        ->assertDontSee('private-player@example.test');
});

it('returns empty social data for players without an account', function () {
    $player = MinecraftPlayer::factory()->create(['account_id' => null]);

    $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/authorize', [
            'uuid' => $player->uuid,
        ])
        ->assertOk()
        ->assertJsonPath('player.social.blocked_uuids', [])
        ->assertJsonPath('player.social.incoming_friend_requests', 0);
});

it('sends exactly the documented fields, since PCBridge generates its models from them', function () {
    $this->travelTo('2026-12-21 10:00:00');
    Role::factory()->member()->create();
    $account = Account::factory()->create();
    $account->badges()->attach(Badge::factory()->create());
    $player = MinecraftPlayer::factory()->for($account)->create(['last_seen_at' => '2026-12-14 10:00:00']);
    PlayerOpElevation::factory()->active()->create(['player_id' => $player->id]);
    $bannedPlayer = MinecraftPlayer::factory()->create();
    GamePlayerBan::factory()->bannedPlayer($bannedPlayer)->create();
    GameIPBan::factory()->bannedBy(MinecraftPlayer::factory())->create(['ip_address' => '192.0.2.1']);
    $authorize = fn (array $input) => $this->withServerToken()
        ->postJson('http://api.localhost/v3/server/connection/authorize', $input)
        ->assertOk();

    $permitted = $authorize(['uuid' => $player->uuid])->json('player');
    $newPlayer = $authorize(['uuid' => MinecraftUUID::random()->trimmed(), 'alias' => 'foo'])->json('player');
    $bans = $authorize(['uuid' => $bannedPlayer->uuid, 'ip' => '192.0.2.1'])->json('bans');

    $schemas = json_decode(file_get_contents(base_path('docs/openapi/v3.json')), true)['components']['schemas'];
    $documented = fn (string $schema): array => collect($schemas[$schema]['properties'])->keys()->sort()->values()->all();
    $sent = fn (array $data): array => collect($data)->keys()->sort()->values()->all();

    expect($sent($permitted))->toBe($documented('MinecraftConnectionPlayerData'))
        ->and($sent($permitted['account']))->toBe($documented('Account'))
        ->and($sent($permitted['player']))->toBe($documented('MinecraftPlayer'))
        ->and($sent($permitted['roles'][0]))->toBe($documented('MinecraftConnectionRoleData'))
        ->and($sent($permitted['badges'][0]))->toBe($documented('MinecraftConnectionBadgeData'))
        ->and($sent($permitted['elevation']))->toBe($documented('PlayerOpElevation'))
        ->and($sent($newPlayer['player']))->toBe($documented('MinecraftPlayer'))
        ->and($sent($bans['uuid']))->toBe($documented('MinecraftPlayerBanData'))
        ->and($sent($bans['ip']))->toBe($documented('GameIPBan'));
    expect($permitted['player']['last_seen_at'])->toBe('2026-12-21T10:00:00.000000Z');
});
