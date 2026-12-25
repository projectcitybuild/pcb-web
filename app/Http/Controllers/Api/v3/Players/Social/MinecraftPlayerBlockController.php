<?php

namespace App\Http\Controllers\Api\v3\Players\Social;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\Social\Services\SocialAccountResolver;
use App\Domains\Social\UseCases\BlockAccount;
use App\Domains\Social\UseCases\UnblockAccount;
use App\Http\Controllers\ApiController;
use App\Http\Data\Api\v3\Players\Social\SocialAccountData;
use App\Models\AccountBlock;
use Dedoc\Scramble\Attributes\Response as OpenApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MinecraftPlayerBlockController extends ApiController
{
    public function __construct(
        private readonly SocialAccountResolver $resolver,
    ) {}

    /**
     * Accounts this player has blocked.
     *
     * @response array{data: list<SocialAccountData>}
     */
    public function index(MinecraftUUID $minecraftUUID): JsonResponse
    {
        $account = $this->resolver->actor($minecraftUUID);

        $blocks = AccountBlock::where('blocker_account_id', $account->id)
            ->with('blocked.minecraftAccount')
            ->latest()
            ->get();

        return response()->json([
            'data' => $blocks
                ->map(fn (AccountBlock $block) => SocialAccountData::fromAccount($block->blocked, $block->created_at)->toArray())
                ->all(),
        ]);
    }

    /**
     * Block a player. Also removes any friendship and pending friend requests between them.
     */
    #[OpenApiResponse(status: 201, type: SocialAccountData::class)]
    public function store(
        Request $request,
        MinecraftUUID $minecraftUUID,
        BlockAccount $blockAccount,
    ): JsonResponse {
        $validated = $request->validate([
            'target_uuid' => ['required', 'string', new MinecraftUUIDRule],
        ]);
        [$blocker, $blocked] = $this->resolver->actorAndTarget(
            $minecraftUUID,
            new MinecraftUUID($validated['target_uuid']),
        );

        $block = $blockAccount->execute($blocker, $blocked);
        $blocked->load('minecraftAccount');

        return response()->json(SocialAccountData::fromAccount($blocked, $block->created_at)->toArray(), 201);
    }

    public function destroy(
        MinecraftUUID $minecraftUUID,
        string $targetUuid,
        UnblockAccount $unblockAccount,
    ): JsonResponse {
        [$blocker, $blocked] = $this->resolver->actorAndTarget($minecraftUUID, new MinecraftUUID($targetUuid));

        $unblockAccount->execute($blocker, $blocked);

        return response()->json([]);
    }
}
