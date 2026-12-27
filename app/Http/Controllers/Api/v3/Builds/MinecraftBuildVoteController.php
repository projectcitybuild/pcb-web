<?php

namespace App\Http\Controllers\Api\v3\Builds;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Builds\MinecraftBuildData;
use App\Models\MinecraftBuild;
use App\Models\MinecraftBuildVote;
use App\Models\MinecraftPlayer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MinecraftBuildVoteController extends ApiController
{
    public function store(Request $request, MinecraftBuild $build): MinecraftBuildData
    {
        $input = $request->validate([
            'player_uuid' => ['required', new MinecraftUUIDRule],
            'alias' => ['string'],
        ]);

        $player = MinecraftPlayer::firstOrCreate(
            uuid: MinecraftUUID::tryParse($input['player_uuid']),
            alias: $request->request->get('alias'),
        );

        if ($build->player_id === $player->id) {
            throw ValidationException::withMessages([
                'error' => 'You cannot vote for your own build',
            ]);
        }

        try {
            // The total is changed first, so that simultaneous votes for a build wait for each other. In the other order,
            // they deadlock.
            DB::transaction(function () use ($player, $build) {
                $build->increment('votes');

                MinecraftBuildVote::create([
                    'player_id' => $player->id,
                    'build_id' => $build->id,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'error' => 'You have already voted for this build',
            ]);
        }

        // Refreshed because the total can include votes that were cast after the build was loaded.
        return MinecraftBuildData::fromModel($build->refresh());
    }

    public function destroy(Request $request, MinecraftBuild $build): MinecraftBuildData
    {
        $input = $request->validate([
            'player_uuid' => ['required', new MinecraftUUIDRule],
        ]);

        $player = MinecraftPlayer::whereUuid(MinecraftUUID::tryParse($input['player_uuid']))
            ->first();

        DB::transaction(function () use ($player, $build) {
            $build->decrement('votes');

            // An unknown player cannot have voted.
            $deleted = $player === null ? 0 : MinecraftBuildVote::where('player_id', $player->id)
                ->where('build_id', $build->id)
                ->delete();

            if ($deleted === 0) {
                throw ValidationException::withMessages([
                    'error' => 'You have not voted for this build',
                ]);
            }
        });

        return MinecraftBuildData::fromModel($build->refresh());
    }
}
