<?php

use App\Core\Domains\Environment\Environment;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const array TABLES = ['minecraft_homes', 'minecraft_warps'];

    /**
     * Replaces the world name of homes and warps with a foreign key to minecraft_worlds.
     *
     * Local databases hold seeded homes and warps, whose world names match no real world. Their names aren't looked up;
     * a world is made for each instead.
     */
    public function up(): void
    {
        // Every name is resolved before the schema is changed, because schema changes can't be rolled back.
        $worldIds = DB::table('minecraft_homes')->select('world')
            ->union(DB::table('minecraft_warps')->select('world'))
            ->pluck('world')
            ->mapWithKeys(fn (string $name): array => [
                $name => Environment::isLocalDev() ? $this->makeLocalWorld($name) : $this->worldIdFor($name),
            ]);

        $unknown = $worldIds->filter(fn (?int $id): bool => $id === null)->keys();

        if ($unknown->isNotEmpty()) {
            throw new RuntimeException(
                'No world is known for: '.$unknown->implode(', ').'. For each of these, name its world '
                    .'that in the admin panel, adding the world with its UUID if needed. Then run the migration again.',
            );
        }

        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedBigInteger('world_id')->nullable()->after('world');
            });

            foreach ($worldIds as $name => $id) {
                DB::table($table)->where('world', $name)->update(['world_id' => $id]);
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->unsignedBigInteger('world_id')->nullable(false)->change();
                $blueprint->foreign('world_id')->references('id')->on('minecraft_worlds')->restrictOnDelete();
                $blueprint->dropColumn('world');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->string('world')->nullable()->after('world_id');
            });

            DB::statement(
                "UPDATE {$table} INNER JOIN minecraft_worlds ON minecraft_worlds.id = {$table}.world_id "
                    ."SET {$table}.world = minecraft_worlds.name",
            );

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->string('world')->nullable(false)->change();
                $blueprint->dropForeign(['world_id']);
                $blueprint->dropColumn('world_id');
            });
        }
    }

    private function makeLocalWorld(string $name): int
    {
        DB::table('minecraft_worlds')->insertOrIgnore([
            'name' => $name,
            'uuid' => Str::uuid()->toString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) DB::table('minecraft_worlds')->where('name', $name)->value('id');
    }

    /**
     * Teleports record the name that the Minecraft server has for a world, so they are preferred over the name that
     * staff gave it. The latest one wins, for a world that was replaced by another of the same name.
     */
    private function worldIdFor(string $name): ?int
    {
        foreach (['to', 'from'] as $end) {
            $id = DB::table('minecraft_player_teleports')
                ->where("{$end}_world_name", $name)
                ->orderByDesc('teleported_at')
                ->value("{$end}_world_id");

            if ($id !== null) {
                return (int) $id;
            }
        }

        $id = DB::table('minecraft_worlds')->where('name', $name)->value('id');

        return $id === null ? null : (int) $id;
    }
};
