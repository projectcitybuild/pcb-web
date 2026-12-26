<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Allows one vote per player for each build. Simultaneous requests could store the same vote more than once, so
     * the extra votes are deleted first and the earliest is kept.
     */
    public function up(): void
    {
        $this->deleteDuplicateVotes();

        Schema::table('minecraft_build_votes', function (Blueprint $table) {
            $table->unique(['player_id', 'build_id'], 'minecraft_build_votes_player_id_build_id_unique');
        });
    }

    /**
     * Deleting an extra vote never lowers the total. Simultaneous requests all read the same total and wrote back the
     * same result, so an extra vote was never counted, but votes from other players could be lost. The total is only
     * raised when it is lower than the number of voters. A higher total can include votes that have no row, so it is
     * kept.
     */
    private function deleteDuplicateVotes(): void
    {
        DB::transaction(function () {
            $duplicates = DB::table('minecraft_build_votes')
                ->select(['player_id', 'build_id'])
                ->selectRaw('MIN(id) AS earliest_id')
                ->groupBy('player_id', 'build_id')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($duplicates as $duplicate) {
                DB::table('minecraft_build_votes')
                    ->where('player_id', $duplicate->player_id)
                    ->where('build_id', $duplicate->build_id)
                    ->where('id', '>', $duplicate->earliest_id)
                    ->delete();
            }

            foreach ($duplicates->pluck('build_id')->unique() as $buildId) {
                $voterCount = DB::table('minecraft_build_votes')->where('build_id', $buildId)->count();

                DB::table('minecraft_builds')
                    ->where('id', $buildId)
                    ->where('votes', '<', $voterCount)
                    ->update(['votes' => $voterCount]);
            }
        });
    }

    /**
     * The deleted votes are not restored.
     */
    public function down(): void
    {
        // MariaDB drops the index that it made for the player foreign key once the unique index can replace it. The
        // foreign key always needs one of them.
        if (! Schema::hasIndex('minecraft_build_votes', 'minecraft_build_votes_player_id_foreign')) {
            Schema::table('minecraft_build_votes', function (Blueprint $table) {
                $table->index('player_id', 'minecraft_build_votes_player_id_foreign');
            });
        }

        Schema::table('minecraft_build_votes', function (Blueprint $table) {
            $table->dropUnique('minecraft_build_votes_player_id_build_id_unique');
        });
    }
};
