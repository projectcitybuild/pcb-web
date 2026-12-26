<?php

use App\Domains\MinecraftBans\Services\ServerBanStateService;
use App\Models\Server;
use Illuminate\Support\Facades\DB;

it('requires at least one banned UUID for a web mutation', function () {
    $ran = false;

    expect(fn () => app(ServerBanStateService::class)->applyAdminMutation([], function () use (&$ran) {
        $ran = true;
    }))->toThrow(InvalidArgumentException::class, 'At least one banned player UUID is required.');

    expect($ran)->toBeFalse();
});

it('runs a web mutation and records no state when there are no servers', function () {
    $result = app(ServerBanStateService::class)->applyAdminMutation(
        ['069a79f444e94726a5befca90e38aaf5'],
        fn (): string => 'mutated',
    );

    expect($result)->toBe('mutated');
    $this->assertDatabaseCount('minecraft_server_ban_states', 0);
});

it('rolls back the state rows when the web mutation fails', function () {
    Server::factory()->create();

    expect(fn () => app(ServerBanStateService::class)->applyAdminMutation(
        ['069a79f444e94726a5befca90e38aaf5'],
        fn () => throw new RuntimeException('Mutation failed'),
    ))->toThrow(RuntimeException::class, 'Mutation failed');

    expect(DB::table('minecraft_server_ban_states')->count())->toBe(0);
});
