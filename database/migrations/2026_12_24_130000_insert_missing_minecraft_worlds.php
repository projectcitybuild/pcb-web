<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds a world for every world UUID that is referred to but not yet known, so that the next migration can refer to
     * worlds by id. They get a placeholder name, which staff can change later.
     */
    public function up(): void
    {
        DB::statement(<<<'SQL'
            INSERT INTO minecraft_worlds (name, uuid, created_at, updated_at)
            SELECT CONCAT('Unnamed world ', referenced.uuid), referenced.uuid, UTC_TIMESTAMP(), UTC_TIMESTAMP()
            FROM (
                SELECT LOWER(world_uuid) AS uuid FROM minecraft_player_world_times
                UNION
                SELECT LOWER(world_uuid) FROM minecraft_command_executions
                UNION
                SELECT LOWER(last_location_world_uuid) FROM minecraft_players
                UNION
                SELECT LOWER(from_world_uuid) FROM minecraft_player_teleports
                UNION
                SELECT LOWER(to_world_uuid) FROM minecraft_player_teleports
            ) AS referenced
            WHERE referenced.uuid IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM minecraft_worlds WHERE minecraft_worlds.uuid = referenced.uuid)
            SQL);
    }

    /**
     * The added worlds are kept, because nothing marks them apart from the others.
     */
    public function down(): void {}
};
