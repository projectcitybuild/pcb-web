<?php

namespace App\Http\Data\Api\v3\Server\Connection;

use App\Models\Role;
use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;

#[SchemaName('MinecraftConnectionRoleData')]
class MinecraftConnectionRoleData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public ?string $minecraft_name,
        public ?string $minecraft_hover_text,
        public ?string $minecraft_display_name,
        public ?string $role_type,
        public ?int $display_priority,
    ) {}

    public static function fromModel(Role $role): self
    {
        return new self(
            id: $role->id,
            name: $role->name,
            minecraft_name: $role->minecraft_name,
            minecraft_hover_text: $role->minecraft_hover_text,
            minecraft_display_name: $role->minecraft_display_name,
            role_type: $role->role_type,
            display_priority: $role->display_priority,
        );
    }
}
