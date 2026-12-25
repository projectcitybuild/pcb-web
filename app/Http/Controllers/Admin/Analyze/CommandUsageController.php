<?php

namespace App\Http\Controllers\Admin\Analyze;

use App\Domains\MinecraftCommands\Data\CommandActorType;
use App\Domains\MinecraftCommands\Data\CommandExecutionOutcome;
use App\Domains\MinecraftCommands\Data\CommandUsageFilters;
use App\Domains\MinecraftCommands\Services\CommandUsageDashboard;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebAnalyzePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Analyze\AdminCommandUsageDashboardData;
use App\Http\Data\Admin\Analyze\AdminCommandUsageFiltersData;
use App\Http\Data\Admin\Analyze\AdminCommandUsageRowData;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

final class CommandUsageController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use SortsAdminLists;
    use ValidatesDayRange;

    private const COMMANDS_PER_PAGE = 25;

    public function index(Request $request, CommandUsageDashboard $dashboard): Response
    {
        $this->requires(WebAnalyzePermission::VIEW);

        $filters = $this->filters($request);
        $sortableColumns = [
            'command' => 'command_root',
            'executions' => 'executions',
            'players' => 'players',
            'opExecutions' => 'op_executions',
            'failures' => 'failures',
            'lastUsedAt' => 'last_used_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        // Closures, so that paging or sorting the table does not also recalculate the charts.
        return $this->inertiaRender('CommandUsage/CommandUsageDashboard', [
            ...$sortState,
            'filters' => AdminCommandUsageFiltersData::fromFilters($filters),
            'dashboard' => fn (): AdminCommandUsageDashboardData => AdminCommandUsageDashboardData::from(
                $dashboard->forFilters($filters),
            ),
            'commandOptions' => fn (): array => $dashboard->commandOptions(),
            'commands' => fn (): array => $dashboard
                ->commands(
                    filters: $filters,
                    sortColumn: $sortableColumns[$sortState['sort'] ?? 'executions'],
                    sortDirection: $sortState['direction'] ?? 'desc',
                    perPage: self::COMMANDS_PER_PAGE,
                )
                ->withQueryString()
                ->through(fn (object $row): array => AdminCommandUsageRowData::fromRow($row)->toArray())
                ->toArray(),
        ]);
    }

    private function filters(Request $request): CommandUsageFilters
    {
        $validated = $request->validate([
            ...$this->dayRangeRules($request),
            'command' => ['nullable', 'string', 'max:191'],
            'input' => ['nullable', 'string', 'max:255'],
            'player' => ['nullable', 'string', 'max:255'],
            'actor_type' => ['nullable', 'string', Rule::enum(CommandActorType::class)],
            'outcome' => ['nullable', 'string', Rule::in([
                ...array_column(CommandExecutionOutcome::cases(), 'value'),
                CommandUsageFilters::OUTCOME_NOT_RECORDED,
            ])],
            'op' => ['nullable', 'string', Rule::in(['yes', 'no'])],
        ]);

        // Commands are recorded without their slash, but people often type it.
        $command = ltrim($validated['command'] ?? '', '/');

        return new CommandUsageFilters(
            range: $this->dayRange($validated),
            command: $command === '' ? null : $command,
            input: $validated['input'] ?? null,
            player: $validated['player'] ?? null,
            actorType: isset($validated['actor_type']) ? CommandActorType::from($validated['actor_type']) : null,
            outcome: $validated['outcome'] ?? null,
            wasOp: isset($validated['op']) ? $validated['op'] === 'yes' : null,
        );
    }
}
