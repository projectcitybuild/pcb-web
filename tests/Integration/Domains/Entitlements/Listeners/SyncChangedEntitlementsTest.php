<?php

use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\MinecraftEventBus\Data\ServerEventType;
use App\Models\Account;
use App\Models\ExternalAccount;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftServerEvent;
use App\Models\ServerToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->account = Account::factory()->create();
    ServerToken::factory()->create();
});

it('syncs Discord and every Minecraft player of the account', function () {
    ExternalAccount::factory()->for($this->account)->create(['provider_user_id' => '123456789012345678']);
    $players = MinecraftPlayer::factory()->count(2)->create(['account_id' => $this->account->id]);
    MinecraftPlayer::factory()->create(['account_id' => Account::factory()->create()->id]);
    Queue::fake([SyncDiscordRoleJob::class]);

    EntitlementsChanged::dispatch($this->account->id);

    Queue::assertPushedTimes(SyncDiscordRoleJob::class, 1);
    expect(MinecraftServerEvent::where('type', ServerEventType::PLAYER_CHANGED)->pluck('key')->all())
        ->toEqualCanonicalizing($players->map(fn (MinecraftPlayer $player): string => str_replace('-', '', $player->uuid))->all());
});

it('syncs nothing when the change is rolled back', function () {
    MinecraftPlayer::factory()->create(['account_id' => $this->account->id]);
    Queue::fake([SyncDiscordRoleJob::class]);

    DB::beginTransaction();
    EntitlementsChanged::dispatch($this->account->id);
    DB::rollBack();

    Queue::assertNothingPushed();
    expect(MinecraftServerEvent::count())->toBe(0);
});
