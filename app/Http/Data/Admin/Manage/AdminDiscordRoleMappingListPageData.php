<?php

namespace App\Http\Data\Admin\Manage;

use Spatie\LaravelData\Data;

final class AdminDiscordRoleMappingListPageData extends Data
{
    /**
     * @param  list<array{id: int, name: string}>  $roles
     * @param  list<array{id: int, role_id: int, role_name: string, discord_role_id: string, enabled: bool}>  $mappings
     */
    public function __construct(
        public ?string $guild_id,
        public bool $guild_configured,
        public array $roles,
        public array $mappings,
    ) {}
}
