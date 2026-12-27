<?php

namespace App\Http\Controllers\Admin\Review\BanAppeals;

use App\Core\Data\Exceptions\NotImplementedException;
use App\Domains\MinecraftBanAppeals\BanAppealSignedUrl;
use App\Domains\MinecraftBanAppeals\Data\BanAppealStatus;
use App\Domains\MinecraftBanAppeals\Exceptions\AppealAlreadyDecidedException;
use App\Domains\MinecraftBanAppeals\Exceptions\NoPlayerForActionException;
use App\Domains\MinecraftBanAppeals\Notifications\BanAppealUpdatedNotification;
use App\Domains\MinecraftBanAppeals\UseCases\UpdateBanAppeal;
use App\Domains\MinecraftBans\Exceptions\BanNotFoundException;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Permissions\WebReviewPermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Data\Admin\Review\BanAppeals\AdminBanAppealData;
use App\Http\Data\Admin\Review\BanAppeals\AdminBanAppealPageData;
use App\Http\Requests\Admin\Review\BanAppealUpdateRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\BanAppeal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

class BanAppealController
{
    use AuthorizesPermissions;
    use RendersAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebReviewPermission::BAN_APPEALS_VIEW);

        $statusFilter = $request->string('status')->toString();

        // Get ban appeals paginated in the order:
        // Pending appeal (newest first), then all other appeals (newest first)
        $banAppeals = function () use ($statusFilter) {
            return BanAppeal::query()
                ->when($statusFilter === 'open', fn (Builder $query) => $query->where('status', BanAppealStatus::PENDING->value))
                ->when($statusFilter === 'completed', fn (Builder $query) => $query->where('status', '!=', BanAppealStatus::PENDING->value))
                ->orderByRaw('FIELD(status, ?) DESC', [BanAppealStatus::PENDING->value])
                ->with('gamePlayerBan.bannedPlayer')
                ->orderBy('created_at', 'desc')
                ->paginate(50);
        };

        $canViewEmail = $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL);

        return $this->adminList(
            $request,
            component: 'BanAppeals/BanAppealList',
            prop: 'banAppeals',
            paginate: $banAppeals,
            toData: fn (BanAppeal $appeal): AdminBanAppealData => AdminBanAppealData::fromModel($appeal, $canViewEmail),
            props: ['filters' => ['status' => $statusFilter]],
        );
    }

    public function show(BanAppeal $banAppeal): Response
    {
        $this->requires(WebReviewPermission::BAN_APPEALS_VIEW);

        $banAppeal->load([
            'account',
            'gamePlayerBan.bannerPlayer',
            'gamePlayerBan.bannedPlayer',
            'deciderPlayer',
        ]);

        return $this->inertiaRender('BanAppeals/BanAppealShow', new AdminBanAppealPageData(
            banAppeal: AdminBanAppealData::fromModel(
                $banAppeal,
                $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL),
            ),
        ));
    }

    public function update(
        UpdateBanAppeal $useCase,
        BanAppealUpdateRequest $request,
        BanAppeal $banAppeal,
    ): RedirectResponse {
        $this->requires(WebReviewPermission::BAN_APPEALS_DECIDE);

        $validated = $request->validated();

        try {
            $useCase->execute(
                banAppeal: $banAppeal,
                decidingAccount: $request->user(),
                decisionNote: $validated['decision_note'],
                status: BanAppealStatus::from($validated['status']),
            );
        } catch (NotImplementedException $e) {
            throw ValidationException::withMessages([
                'error' => ['This unban decision is not supported currently. Please contact an admin.'],
            ]);
        } catch (BanNotFoundException $e) {
            throw ValidationException::withMessages([
                'error' => ['Unable to unban player, they are not currently banned.'],
            ]);
        } catch (AppealAlreadyDecidedException $e) {
            throw ValidationException::withMessages([
                'error' => ['This appeal has already been decided.'],
            ]);
        } catch (NoPlayerForActionException $e) {
            throw ValidationException::withMessages([
                'error' => ['Please link a Minecraft account before deciding ban appeals.'],
            ]);
        }

        $banAppeal->notify(new BanAppealUpdatedNotification(BanAppealSignedUrl::for($banAppeal)));

        return to_route(RoutesWebAdmin::REVIEW_BAN_APPEALS_SHOW, $banAppeal)
            ->with(['success' => 'Ban appeal updated and closed']);
    }
}
