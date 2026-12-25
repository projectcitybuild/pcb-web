<?php

namespace App\Http\Controllers\Admin\Manage\Trophies;

use App\Core\Utilities\LikePattern;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountOptionData;
use App\Models\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Finds the account to give a trophy to, by its username or the alias of a linked player.
 */
class TrophyAccountSearchController extends WebController
{
    use AuthorizesPermissions;

    public function __invoke(Request $request): JsonResponse
    {
        $this->requires(WebManagePermission::TROPHIES_EDIT);

        $validated = $request->validate([
            'search' => ['required', 'string', 'min:2', 'max:64'],
        ]);
        $pattern = LikePattern::contains($validated['search']);

        $accounts = Account::whereNull('deleted_at')
            ->where(fn (Builder $query) => $query
                ->where('username', 'like', $pattern)
                ->orWhereHas('minecraftAccount', fn (Builder $query) => $query->where('alias', 'like', $pattern)))
            ->orderBy('username')
            ->limit(10)
            ->get();

        return response()->json(
            $accounts->map(fn (Account $account): array => AdminAccountOptionData::fromModel($account)->toArray()),
        );
    }
}
