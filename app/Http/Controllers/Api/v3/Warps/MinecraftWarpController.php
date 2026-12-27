<?php

namespace App\Http\Controllers\Api\v3\Warps;

use App\Core\Domains\MinecraftCoordinate\ValidatesCoordinates;
use App\Core\Domains\Pagination\HasPaginatedApi;
use App\Domains\MinecraftWorlds\Services\MinecraftWorldResolver;
use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Warps\MinecraftWarpData;
use App\Models\MinecraftWarp;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class MinecraftWarpController extends ApiController
{
    use HasPaginatedApi;
    use ValidatesCoordinates;

    /**
     * @response array{
     *     current_page: int,
     *     data: list<MinecraftWarpData>,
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
            MinecraftWarp::with('world')->orderBy('name', 'asc')->paginate($pageSize),
            MinecraftWarpData::class,
        );
    }

    /**
     * @response list<MinecraftWarpData>
     */
    public function bulk(Request $request): array
    {
        return MinecraftWarpData::collect(MinecraftWarp::with('world')->orderBy('name', 'asc')->get())->toArray();
    }

    public function show(Request $request, MinecraftWarp $warp): MinecraftWarpData
    {
        return MinecraftWarpData::from($warp);
    }

    #[OpenApiResponse(status: 201, type: MinecraftWarpData::class)]
    public function store(Request $request, MinecraftWorldResolver $worlds): JsonResponse
    {
        /** @schemaName MinecraftWarpStoreRequest */
        $validated = $request->validate([
            'name' => ['required', 'string', 'alpha_dash', Rule::unique(MinecraftWarp::tableName())],
            ...$this->worldUuidCoordinateRules,
        ]);

        return response()->json(
            MinecraftWarpData::from(MinecraftWarp::create($worlds->withWorldId($validated)))->toArray(),
            201,
        );
    }

    public function update(Request $request, MinecraftWarp $warp, MinecraftWorldResolver $worlds): MinecraftWarpData
    {
        /** @schemaName MinecraftWarpUpdateRequest */
        $validated = $request->validate([
            'name' => ['required', 'string', 'alpha_dash', Rule::unique(MinecraftWarp::tableName())->ignore($warp)],
            ...$this->worldUuidCoordinateRules,
        ]);

        $warp->update($worlds->withWorldId($validated));

        return MinecraftWarpData::from($warp);
    }

    public function destroy(Request $request, MinecraftWarp $warp): JsonResponse
    {
        $warp->delete();

        return response()->json([]);
    }
}
