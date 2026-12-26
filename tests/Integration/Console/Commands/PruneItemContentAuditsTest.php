<?php

use App\Domains\MinecraftItemContentModeration\Jobs\PruneExpiredItemContentData;
use Illuminate\Support\Facades\Queue;

it('queues the item content cleanup job', function () {
    Queue::fake([PruneExpiredItemContentData::class]);

    $this->artisan('item-content-audits:prune')
        ->expectsOutput('Item content audit cleanup job queued.')
        ->assertSuccessful();

    Queue::assertPushed(PruneExpiredItemContentData::class, 1);
});
