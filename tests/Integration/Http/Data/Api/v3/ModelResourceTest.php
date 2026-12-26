<?php

use App\Models\MinecraftBuild;
use App\Models\MinecraftPlayer;
use App\Models\MinecraftWarp;

it('returns build items with their existing fields and paginator envelope', function () {
    $player = MinecraftPlayer::factory()->create();
    $build = MinecraftBuild::factory()->create([
        'player_id' => $player->id,
        'name' => 'contract-build',
    ]);

    $this->withServerToken()
        ->getJson('http://api.localhost/v3/builds?page_size=1')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [[
                'id', 'player_id', 'name', 'description', 'lore', 'votes', 'world',
                'x', 'y', 'z', 'pitch', 'yaw', 'created_at', 'updated_at',
            ]],
            'links',
            'current_page',
            'total',
        ])
        ->assertJsonPath('data.0.id', $build->id)
        ->assertJsonPath('data.0.name', $build->name);
});

it('returns warp items with their existing fields and paginator envelope', function () {
    $warp = MinecraftWarp::factory()->create(['name' => 'contract-warp']);

    $this->withServerToken()
        ->getJson('http://api.localhost/v3/warps?page_size=1')
        ->assertOk()
        ->assertJsonStructure([
            'data' => [[
                'id', 'name', 'world_uuid', 'world_name', 'x', 'y', 'z', 'pitch', 'yaw',
                'created_at', 'updated_at',
            ]],
            'links',
            'current_page',
            'total',
        ])
        ->assertJsonPath('data.0.id', $warp->id)
        ->assertJsonPath('data.0.name', $warp->name)
        ->assertJsonPath('data.0.pitch', (string) $warp->pitch)
        ->assertJsonPath('data.0.created_at', $warp->created_at->toISOString());
});

it('returns a build with its loaded player fields', function () {
    $player = MinecraftPlayer::factory()->create();
    $build = MinecraftBuild::factory()->create(['player_id' => $player->id]);

    $this->withServerToken()
        ->getJson("http://api.localhost/v3/builds/{$build->id}")
        ->assertOk()
        ->assertJsonPath('id', $build->id)
        ->assertJsonPath('player.id', $player->id)
        ->assertJsonPath('player.uuid', $player->uuid)
        ->assertJsonStructure([
            'id', 'player_id', 'name', 'description', 'lore', 'votes', 'world',
            'x', 'y', 'z', 'pitch', 'yaw', 'created_at', 'updated_at',
            'player' => ['id', 'uuid', 'alias', 'sessions', 'created_at', 'updated_at'],
        ]);
});
