<?php

use App\Domains\MinecraftPlayerMail\Data\PlayerMailBroadcastStatus;
use App\Domains\MinecraftPlayerMail\Jobs\DistributePlayerMailJob;
use App\Domains\MinecraftPlayerMail\Jobs\RecoverPlayerMailBroadcastsJob;
use App\Models\PlayerMailBroadcast;
use Illuminate\Support\Facades\Queue;

it('redispatches queued and processing broadcasts idle for at least five minutes from their saved cursor', function () {
    $this->travelTo('2026-11-23 12:00:00');

    $queuedBroadcast = PlayerMailBroadcast::factory()->create([
        'status' => PlayerMailBroadcastStatus::QUEUED,
        'last_player_id' => 17,
        'updated_at' => now()->subMinutes(5),
    ]);
    $processingBroadcast = PlayerMailBroadcast::factory()->create([
        'status' => PlayerMailBroadcastStatus::PROCESSING,
        'last_player_id' => 25,
        'updated_at' => now()->subMinutes(6),
    ]);
    PlayerMailBroadcast::factory()->create([
        'status' => PlayerMailBroadcastStatus::QUEUED,
        'updated_at' => now()->subMinutes(4),
    ]);
    PlayerMailBroadcast::factory()->create([
        'status' => PlayerMailBroadcastStatus::COMPLETED,
        'updated_at' => now()->subMinutes(6),
    ]);
    PlayerMailBroadcast::factory()->create([
        'status' => PlayerMailBroadcastStatus::FAILED,
        'updated_at' => now()->subMinutes(6),
    ]);
    Queue::fake([DistributePlayerMailJob::class]);

    (new RecoverPlayerMailBroadcastsJob)->handle();

    Queue::assertPushed(DistributePlayerMailJob::class, 2);
    Queue::assertPushed(
        DistributePlayerMailJob::class,
        fn (DistributePlayerMailJob $job): bool => $job->broadcastId === $queuedBroadcast->id
            && $job->expectedLastPlayerId === 17,
    );
    Queue::assertPushed(
        DistributePlayerMailJob::class,
        fn (DistributePlayerMailJob $job): bool => $job->broadcastId === $processingBroadcast->id
            && $job->expectedLastPlayerId === 25,
    );
});
