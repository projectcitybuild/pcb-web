<?php

namespace Tests\Support;

use App\Models\Account;
use App\Models\Role;

trait StaffAccountFactory
{
    protected function createStaffAccountWithPermissions(array $permissionNames): Account
    {
        $account = Account::factory()
            ->hasFinishedTotp()
            ->create();
        $role = Role::factory()->staff()->create();
        $account->roles()->attach($role->id);

        $role->permissions()->createMany(
            array_map(fn (string $name): array => ['permission' => $name], $permissionNames),
        );

        return $account;
    }
}
