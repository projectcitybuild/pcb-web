<?php

namespace App\Http\Controllers\Api\v3\Builds;

use App\Core\Domains\MinecraftCoordinate\ValidatesCoordinates;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Core\Domains\Pagination\HasPaginatedApi;
use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Builds\MinecraftBuildData;
use App\Models\MinecraftBuild;
use App\Models\MinecraftBuildVote;
use App\Models\MinecraftPlayer;
use Dedoc\Scramble\Attributes\BodyParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class MinecraftBuildController extends ApiController
{
    use HasPaginatedApi;
    use ValidatesCoordinates;

    /**
     * @response array{
     *     current_page: int,
     *     data: list<MinecraftBuildData>,
     *     first_page_url: string|null,
     *     from: int|null,
     *     last_page_url: string|null,
     *     last_page: int,
     *     links: list<array{url: string|null, label: string, active: bool}>,
     *     next_page_url: string|null,
     *     path: string|null,
     *     per_page: int,
     *     prev_page_url: string|null,
     *     to: int|null,
     *     total: int
     * }
     */
    public function index(Request $request): array
    {
        $validated = $request->validate([
            ...$this->paginationRules,
        ]);

        $pageSize = $this->pageSize($validated);

        return $this->paginatedData(
            MinecraftBuild::orderBy('votes', 'desc')->paginate($pageSize),
            MinecraftBuildData::class,

        );
    }

    public function show(Request $request, MinecraftBuild $build): MinecraftBuildData
    {
        $build->load('player');
        return MinecraftBuildData::fromModel($build);
    }

    public function store(Request $request): MinecraftBuildData
    {
        $validated = $request->validate([
            'player_uuid' => ['required', new MinecraftUUIDRule],
            'alias' => 'required',
            'name' => ['required', Rule::unique(MinecraftBuild::tableName())],
            ...$this->coordinateRules,
        ]);

        $player = MinecraftPlayer::firstOrCreate(
            uuid: new MinecraftUUID($validated['player_uuid']),
            alias: $validated['alias'],
        );
        $validated['player_id'] = $player->id;

        // Refreshed so database defaults such as the vote count are included in the response.
        return MinecraftBuildData::fromModel(MinecraftBuild::create($validated)->refresh());
    }

    public function update(Request $request, MinecraftBuild $build): MinecraftBuildData
    {
        $validated = $request->validate([
            'player_uuid' => ['required', new MinecraftUUIDRule],
            'name' => ['required', Rule::unique(MinecraftBuild::tableName())->ignore($build)],
            ...$this->coordinateRules,
        ]);

        $this->assertHasWriteAccess(build: $build, uuid: $validated['player_uuid']);

        $build->update($validated);

        return MinecraftBuildData::fromModel($build);
    }

    #[BodyParameter('description', type: 'string|null')]
    #[BodyParameter('lore', type: 'string|null')]
    public function patch(Request $request, MinecraftBuild $build): MinecraftBuildData
    {
        $validated = $request->validate([
            'player_uuid' => ['required', new MinecraftUUIDRule],
            'name' => ['sometimes', 'required', 'string', Rule::unique(MinecraftBuild::tableName())->ignore($build)],
        ]);

        $this->assertHasWriteAccess(build: $build, uuid: $validated['player_uuid']);

        if (array_key_exists('name', $validated)) {
            $build->name = $validated['name'];
        }
        if ($request->request->has('description')) {
            $description = $request->request->get('description');
            $build->description = empty($description) ? null : $description;
        }
        if ($request->request->has('lore')) {
            $lore = $request->request->get('lore');
            $build->lore = empty($lore) ? null : $lore;
        }
        $build->save();

        return MinecraftBuildData::fromModel($build);
    }

    public function destroy(Request $request, MinecraftBuild $build): JsonResponse
    {
        $validated = $request->validate([
            'player_uuid' => ['required', new MinecraftUUIDRule],
        ]);

        $this->assertHasWriteAccess(build: $build, uuid: $validated['player_uuid']);

        DB::transaction(function () use ($build) {
            MinecraftBuildVote::where('build_id', $build->id)->delete();
            $build->delete();
        });

        return response()->json([]);
    }

    /**
     * Ensures the given player UUID has the ability to modify the given build.
     * Basically checks the UUID is the build owner or a staff member.
     */
    // TODO: use MinecraftBuildPolicy
    private function assertHasWriteAccess(MinecraftBuild $build, string $uuid): void
    {
        $uuid = new MinecraftUUID($uuid);
        $player = MinecraftPlayer::whereUuid($uuid)->first();
        abort_if($player === null, 400, 'Player not found');

        $isBuildOwner = $build->player_id === $player->id;
        $isStaff = $player->account?->isStaff() ?? false;
        abort_if(! $isBuildOwner && ! $isStaff, 403, 'Only the build owner can edit this build');
    }
}
