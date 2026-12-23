<?php

use App\Core\Domains\Discord\Jobs\SyncDiscordRoleJob;
use App\Domains\Entitlements\Events\EntitlementsChanged;
use App\Domains\MinecraftEventBus\Jobs\NotifyMinecraftPlayerUpdatedJob;
use App\Models\Account;
use App\Models\ExternalAccount;
use App\Models\MinecraftPlayer;
use App\Models\Server;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->account = Account::factory()->create();
    Server::factory()->create(['web_port' => 8080]);
});

it('syncs Discord and every Minecraft player of the account', function () {
    ExternalAccount::factory()->for($this->account)->create(['provider_user_id' => '123456789012345678']);
    $players = MinecraftPlayer::factory()->count(2)->create(['account_id' => $this->account->id]);
    MinecraftPlayer::factory()->create(['account_id' => Account::factory()->create()->id]);
    Queue::fake([SyncDiscordRoleJob::class, NotifyMinecraftPlayerUpdatedJob::class]);

    EntitlementsChanged::dispatch($this->account->id);

    Queue::assertPushedTimes(SyncDiscordRoleJob::class, 1);
    expect(Queue::pushed(NotifyMinecraftPlayerUpdatedJob::class)
        ->map(fn (NotifyMinecraftPlayerUpdatedJob $job): string => $job->uuid->trimmed())
        ->all()
    )->toEqualCanonicalizing($players->map(fn (MinecraftPlayer $player): string => str_replace('-', '', $player->uuid))->all());
});

it('queues one server sync per player when entitlements change several times at once', function () {
    MinecraftPlayer::factory()->create(['account_id' => $this->account->id]);
    Queue::fake([NotifyMinecraftPlayerUpdatedJob::class]);

    EntitlementsChanged::dispatch($this->account->id);
    EntitlementsChanged::dispatch($this->account->id);

    Queue::assertPushedTimes(NotifyMinecraftPlayerUpdatedJob::class, 1);
});

it('syncs nothing when the change is rolled back', function () {
    MinecraftPlayer::factory()->create(['account_id' => $this->account->id]);
    Queue::fake([NotifyMinecraftPlayerUpdatedJob::class]);

    DB::beginTransaction();
    EntitlementsChanged::dispatch($this->account->id);
    DB::rollBack();

    Queue::assertNothingPushed();
});
