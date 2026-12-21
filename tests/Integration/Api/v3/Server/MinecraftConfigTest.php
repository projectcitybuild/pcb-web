<?php

use App\Models\MinecraftConfig;

it('rejects requests without a server token', function () {
    $this->getJson('http://api.localhost/v3/server/config')
        ->assertUnauthorized();
});

it('returns the config with the highest version regardless of creation order', function () {
    $latest = MinecraftConfig::factory()->create(['version' => 3]);
    MinecraftConfig::factory()->create(['version' => 1]);
    MinecraftConfig::factory()->create(['version' => 2]);

    $this->withServerToken()
        ->getJson('http://api.localhost/v3/server/config')
        ->assertOk()
        ->assertJsonPath('id', $latest->id)
        ->assertJsonPath('version', 3)
        ->assertJsonPath('config', $latest->config);
});

it('returns empty config data when no config exists', function () {
    $this->withServerToken()
        ->getJson('http://api.localhost/v3/server/config')
        ->assertOk()
        ->assertJsonPath('id', null)
        ->assertJsonPath('config', null)
        ->assertJsonPath('version', null);
});
