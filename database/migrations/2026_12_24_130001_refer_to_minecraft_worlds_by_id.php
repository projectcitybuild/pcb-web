<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const string WORLD_TIMES = 'minecraft_player_world_times';

    /**
     * Every column that held a world UUID: table, UUID column, id column, and whether it may be null.
     */
    private const array COLUMNS = [
        [self::WORLD_TIMES, 'world_uuid', 'world_id', false],
        ['minecraft_command_executions', 'world_uuid', 'world_id', true],
        ['minecraft_players', 'last_location_world_uuid', 'last_location_world_id', true],
        ['minecraft_player_teleports', 'from_world_uuid', 'from_world_id', false],
        ['minecraft_player_teleports', 'to_world_uuid', 'to_world_id', false],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as [$table, $uuidColumn, $idColumn, $nullable]) {
            Schema::table($table, function (Blueprint $blueprint) use ($uuidColumn, $idColumn) {
                $blueprint->unsignedBigInteger($idColumn)->nullable()->after($uuidColumn);
            });

            DB::statement(
                "UPDATE {$table} INNER JOIN minecraft_worlds ON minecraft_worlds.uuid = {$table}.{$uuidColumn} "
                    ."SET {$table}.{$idColumn} = minecraft_worlds.id",
            );

            Schema::table($table, function (Blueprint $blueprint) use ($idColumn, $nullable) {
                if (! $nullable) {
                    $blueprint->unsignedBigInteger($idColumn)->nullable(false)->change();
                }

                $blueprint->foreign($idColumn)->references('id')->on('minecraft_worlds')->restrictOnDelete();
            });
        }

        // The new unique index is added first, because the foreign key on player_id needs an index at all times.
        Schema::table(self::WORLD_TIMES, function (Blueprint $table) {
            $table->unique(['player_id', 'world_id']);
        });
        Schema::table(self::WORLD_TIMES, function (Blueprint $table) {
            $table->dropUnique('minecraft_player_world_times_player_id_world_uuid_unique');
        });

        foreach (self::COLUMNS as [$table, $uuidColumn]) {
            Schema::table($table, function (Blueprint $blueprint) use ($uuidColumn) {
                $blueprint->dropColumn($uuidColumn);
            });
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as [$table, $uuidColumn, $idColumn, $nullable]) {
            Schema::table($table, function (Blueprint $blueprint) use ($uuidColumn, $idColumn) {
                $blueprint->string($uuidColumn, 36)->nullable()->after($idColumn);
            });

            DB::statement(
                "UPDATE {$table} INNER JOIN minecraft_worlds ON minecraft_worlds.id = {$table}.{$idColumn} "
                    ."SET {$table}.{$uuidColumn} = minecraft_worlds.uuid",
            );

            if (! $nullable) {
                Schema::table($table, function (Blueprint $blueprint) use ($uuidColumn) {
                    $blueprint->string($uuidColumn, 36)->nullable(false)->change();
                });
            }
        }

        Schema::table(self::WORLD_TIMES, function (Blueprint $table) {
            $table->unique(['player_id', 'world_uuid']);
        });
        Schema::table(self::WORLD_TIMES, function (Blueprint $table) {
            $table->dropForeign(['world_id']);
            $table->dropUnique(['player_id', 'world_id']);
        });

        foreach (self::COLUMNS as [$table, , $idColumn]) {
            Schema::table($table, function (Blueprint $blueprint) use ($table, $idColumn) {
                if ($table !== self::WORLD_TIMES) {
                    $blueprint->dropForeign([$idColumn]);
                }

                $blueprint->dropColumn($idColumn);
            });
        }
    }
};
