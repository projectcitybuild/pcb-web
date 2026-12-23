<?php

namespace App\Domains\Entitlements\Data;

use App\Models\Role;

final readonly class HomeAllowance
{
    /**
     * @param  array<string, int>  $sources  Homes granted, keyed by the name of what grants them
     */
    public function __construct(
        public array $sources,
    ) {}

    /**
     * @param  list<Role>  $roles
     * @param  list<ActivePerk>  $perks
     */
    public static function from(array $roles, array $perks): self
    {
        $grants = [
            ...array_map(fn (Role $role): array => [$role->name, $role->additional_homes ?? 0], $roles),
            ...array_map(fn (ActivePerk $it): array => [$it->perk->name, $it->perk->additional_homes * $it->quantity], $perks),
        ];

        $sources = [];
        foreach ($grants as [$name, $homes]) {
            if ($homes > 0) {
                $sources[$name] = ($sources[$name] ?? 0) + $homes;
            }
        }

        return new self($sources);
    }

    public function total(): int
    {
        return array_sum($this->sources);
    }
}
