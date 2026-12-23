<?php

namespace App\Domains\Entitlements\Data;

use App\Models\Role;
use Carbon\CarbonInterface;

/**
 * A role the account has right now.
 */
final readonly class GrantedRole
{
    /**
     * @param  CarbonInterface|null  $expiresAt  Null if the role does not end by itself
     */
    public function __construct(
        public Role $role,
        public ?CarbonInterface $expiresAt = null,
    ) {}
}
