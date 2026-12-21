<?php

namespace Tests\Unit\App\Models;

use App\Models\DonationTier;
use App\Models\Role;

it('belongs to the role it grants', function () {
    $role = Role::factory()->create();
    $tier = DonationTier::factory()->for($role)->create(['name' => 'iron']);

    expect($tier->role->is($role))->toBeTrue()
        ->and($tier->getActivitySubjectName())->toBe('Donation Tier iron')
        ->and($tier->getActivitySubjectLink())->toBeNull();
});
