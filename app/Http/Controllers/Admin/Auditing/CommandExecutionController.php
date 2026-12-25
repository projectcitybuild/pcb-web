<?php

namespace App\Http\Controllers\Admin\Auditing;

use App\Domains\MinecraftCommands\Data\CommandActorType;
use App\Domains\MinecraftCommands\Data\CommandExecutionOutcome;
use App\Domains\MinecraftCommands\Queries\CommandExecutionListQuery;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Auditing\CommandExecutions\AdminCommandExecutionData;
use App\Http\Data\Admin\Auditing\CommandExecutions\AdminCommandExecutionListPageData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\CommandExecution;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

final class CommandExecutionController extends WebController
{
    use RendersAdminApp;
    use SortsAdminLists;

    public function index(Request $request, CommandExecutionListQuery $executionListQuery): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'actor_type' => ['nullable', 'string', Rule::in(array_map(
                fn (CommandActorType $actorType): string => $actorType->value,
                CommandActorType::cases(),
            ))],
            'outcome' => ['nullable', 'string', Rule::in(array_map(
                fn (CommandExecutionOutcome $outcome): string => $outcome->value,
                CommandExecutionOutcome::cases(),
            ))],
        ]);
        $sortableColumns = [
            'commandRoot' => 'command_root',
            'commandInput' => 'command_input',
            'actorType' => 'actor_type',
            'wasOp' => 'was_op',
            'outcome' => 'outcome',
            'createdAt' => 'created_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $query = $executionListQuery->filtered($filters);

        $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

        $executions = $query->paginate(50)
            ->withQueryString()
            ->through(fn (CommandExecution $execution): array => [
                ...AdminCommandExecutionData::fromModel($execution)->toArray(),
                'player' => $execution->player?->alias,
            ]);

        return $this->inertiaRender('CommandExecutions/CommandExecutionList', new AdminCommandExecutionListPageData(
            ...$sortState,
            executions: $executions->toArray(),
            filters: [
                'search' => $filters['search'] ?? '',
                'actor_type' => $filters['actor_type'] ?? '',
                'outcome' => $filters['outcome'] ?? '',
            ],
            indexUrl: route(RoutesWebAdmin::AUDITING_COMMAND_EXECUTIONS_INDEX),
        ));
    }
}
