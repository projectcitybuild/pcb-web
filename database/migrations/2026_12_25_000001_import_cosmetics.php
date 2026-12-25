<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds the cosmetics that PCBridge had in its code before this app defined them.
     */
    public function up(): void
    {
        $now = now();
        $cosmetics = json_decode(file_get_contents(__DIR__.'/data/cosmetics.json'), associative: true, flags: JSON_THROW_ON_ERROR);

        foreach ($cosmetics as $index => $cosmetic) {
            $id = DB::table('cosmetics')->insertGetId([
                'key' => $cosmetic['id'],
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('cosmetic_revisions')->insert([
                'cosmetic_id' => $id,
                'number' => 1,
                'name' => $cosmetic['name'],
                'schema_version' => 1,
                'settings' => json_encode($cosmetic['settings'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * The migration before this one drops the tables.
     */
    public function down(): void {}
};
