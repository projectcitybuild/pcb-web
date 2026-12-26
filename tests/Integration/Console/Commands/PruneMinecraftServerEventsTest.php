<?php

use App\Console\Commands\PruneMinecraftServerEvents;
use App\Models\MinecraftServerEvent;

it('removes only the events that expired', function () {
    $this->freezeSecond();
    $expired = MinecraftServerEvent::factory()->create(['expires_at' => now()]);
    $valid = MinecraftServerEvent::factory()->create(['expires_at' => now()->addSecond()]);

    $this->artisan(PruneMinecraftServerEvents::class)->assertSuccessful();

    $this->assertModelMissing($expired);
    $this->assertModelExists($valid);
});
