<?php

namespace App\Http\Controllers\Admin\Manage\Trophies;

use App\Domains\MinecraftPlayers\Events\MinecraftPlayerUpdated;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountOptionData;
use App\Http\Data\Admin\Manage\Events\AdminEventOptionData;
use App\Http\Data\Admin\Manage\Trophies\AdminTrophyCreatePageData;
use App\Http\Data\Admin\Manage\Trophies\AdminTrophyData;
use App\Http\Data\Admin\Manage\Trophies\AdminTrophyEditPageData;
use App\Http\Requests\Admin\Manage\TrophyRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use App\Models\Event;
use App\Models\MinecraftPlayer;
use App\Models\Trophy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Response;

class TrophyController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::TROPHIES_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'placement' => 'placement',
            'awarded_on' => 'awarded_on',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);
        $event = Event::find($request->integer('event_id'));

        $trophies = function () use ($event, $sortableColumns, $sortState) {
            $query = Trophy::with(['account', 'event']);
            if ($event !== null) {
                $query->whereBelongsTo($event);
            }
            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'id');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Trophies/TrophyList',
            prop: 'trophies',
            paginate: $trophies,
            toData: fn (Trophy $trophy): AdminTrophyData => AdminTrophyData::fromModel($trophy),
            props: [
                'event' => $event === null ? null : AdminEventOptionData::fromModel($event),
                ...$sortState,
            ],
        );
    }

    public function create(Request $request): Response
    {
        $this->requires(WebManagePermission::TROPHIES_EDIT);

        $account = Account::find($request->integer('account_id'));

        return $this->inertiaRender('Trophies/TrophyCreate', new AdminTrophyCreatePageData(
            events: $this->eventOptions(),
            account: $account === null ? null : AdminAccountOptionData::fromModel($account),
            event_id: Event::find($request->integer('event_id'))?->id,
        ));
    }

    public function store(TrophyRequest $request): RedirectResponse
    {
        $trophy = Trophy::create($request->trophyAttributes());
        $this->updatePlayersInGame($trophy->account_id);

        return to_route(RoutesWebAdmin::MANAGE_TROPHIES_INDEX)
            ->with(['success' => 'Trophy awarded successfully.']);
    }

    public function edit(Trophy $trophy): Response
    {
        $this->requires(WebManagePermission::TROPHIES_EDIT);

        return $this->inertiaRender('Trophies/TrophyEdit', new AdminTrophyEditPageData(
            trophy: AdminTrophyData::fromModel($trophy->load(['account', 'event'])),
            events: $this->eventOptions(),
        ));
    }

    public function update(TrophyRequest $request, Trophy $trophy): RedirectResponse
    {
        $previousAccountId = $trophy->account_id;
        $trophy->update($request->trophyAttributes());
        $this->updatePlayersInGame($previousAccountId, $trophy->account_id);

        return to_route(RoutesWebAdmin::MANAGE_TROPHIES_INDEX)
            ->with(['success' => 'Trophy updated successfully.']);
    }

    public function destroy(Trophy $trophy): RedirectResponse
    {
        $this->requires(WebManagePermission::TROPHIES_EDIT);

        $trophy->delete();
        $this->updatePlayersInGame($trophy->account_id);

        return to_route(RoutesWebAdmin::MANAGE_TROPHIES_INDEX)
            ->with(['success' => 'Trophy deleted successfully.']);
    }

    /**
     * Tells the game servers to refresh the accounts' players, whose data includes their trophies.
     */
    private function updatePlayersInGame(int ...$accountIds): void
    {
        MinecraftPlayer::whereIn('account_id', $accountIds)->get()
            ->each(fn (MinecraftPlayer $player) => MinecraftPlayerUpdated::dispatch($player));
    }

    /**
     * @return list<AdminEventOptionData>
     */
    private function eventOptions(): array
    {
        return Event::orderByDesc('starts_on')->orderByDesc('id')->get()
            ->map(fn (Event $event): AdminEventOptionData => AdminEventOptionData::fromModel($event))
            ->values()
            ->all();
    }
}
