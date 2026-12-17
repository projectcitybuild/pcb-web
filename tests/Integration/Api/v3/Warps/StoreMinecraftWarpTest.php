<?php

use App\Models\MinecraftWarp;

it('rejects warp creation without a server token', function () {
    $this->postJson('http://api.localhost/v3/warps', [
        'name' => 'unauthenticated-warp',
        'world' => 'world',
        'x' => 1,
        'y' => 64,
        'z' => 2,
        'pitch' => 0,
        'yaw' => 90,
    ])->assertUnauthorized();

    expect(MinecraftWarp::where('name', 'unauthenticated-warp')->exists())->toBeFalse();
});

it('ignores non-validated attributes when creating a warp', function () {
    $this->withServerToken()->postJson('http://api.localhost/v3/warps', [
        'name' => 'mass-assign-warp',
        'world' => 'world',
        'x' => 1,
        'y' => 64,
        'z' => 2,
        'pitch' => 0,
        'yaw' => 90,
        'created_at' => '2000-01-01 00:00:00',
    ])->assertCreated();

    expect(MinecraftWarp::where('name', 'mass-assign-warp')->first()->created_at->year)
        ->not->toBe(2000);
});
