<?php

namespace App\Http\Controllers\Admin\Auditing;

use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Auditing\CommandExecutions\AdminCommandExecutionData;
use App\Http\Data\Admin\Auditing\OpElevations\AdminOpElevationListPageData;
use App\Http\Data\Admin\Auditing\OpElevations\AdminOpElevationPageData;
use App\Http\Data\Admin\Auditing\OpElevations\AdminPlayerOpElevationData;
use App\Models\CommandExecution;
use App\Models\PlayerOpElevation;
use Illuminate\Http\Request;
use Inertia\Response;

class PlayerOpElevationController extends WebController
{
    use RendersAdminApp;
    use SortsAdminLists;

    public function index(Request $request): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $sortableColumns = [
            'reason' => 'reason',
            'startedAt' => 'started_at',
            'endedAt' => 'ended_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $query = PlayerOpElevation::query()->with([
            'player:id,alias',
            'creationAudit.user:id,username',
        ]);
        $this->applyAdminListSort($query, $sortableColumns, $sortState, 'started_at');
        $elevations = $query->paginate(100, pageName: 'elevation_page')
            ->withQueryString()
            ->through(fn (PlayerOpElevation $elevation): array => AdminPlayerOpElevationData::fromModel($elevation)->toArray());

        return $this->inertiaRender('OpElevations/OpElevationList', new AdminOpElevationListPageData(
            ...$sortState,
            elevations: $elevations->toArray(),
        ));
    }

    public function show(Request $request, PlayerOpElevation $elevation): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $elevation->load([
            'player:id,alias',
            'creationAudit.user:id,username',
        ]);

        $commands = CommandExecution::query()
            ->with('world:id,uuid')
            ->where('elevation_id', $elevation->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(50, pageName: 'command_page')
            ->withQueryString()
            ->through(fn (CommandExecution $command): array => AdminCommandExecutionData::fromModel($command)->toArray());

        return $this->inertiaRender('OpElevations/OpElevationShow', new AdminOpElevationPageData(
            elevation: AdminPlayerOpElevationData::fromModel($elevation),
            commands: $commands->toArray(),
            hasExpiredCommands: $elevation->started_at->lt(CommandExecution::keptSince()),
        ));
    }
}
