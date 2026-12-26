<?php

use App\Domains\Perks\Exceptions\PermissionNodeNotAllowedException;
use App\Models\Perk;
use App\Models\PerkPermission;

it('refuses to save a permission node that is not on the allowlist', function (string $node) {
    $perk = Perk::factory()->create();

    expect(fn () => $perk->permissions()->create(['node' => $node]))
        ->toThrow(PermissionNodeNotAllowedException::class);

    $this->assertDatabaseCount(PerkPermission::tableName(), 0);
})->with([
    'everything' => '*',
    'wildcard over allowed nodes' => 'pcbridge.build.*',
    'LuckPerms group' => 'group.admin',
    'web permission' => 'web.manage.roles.edit',
]);
