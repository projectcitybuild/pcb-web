<?php

namespace App\Http\Controllers\Admin\Analyze;

use App\Domains\MinecraftCommands\Data\CommandActorType;
use App\Domains\MinecraftCommands\Data\CommandExecutionOutcome;
use App\Domains\MinecraftCommands\Data\CommandUsageFilters;
use App\Domains\MinecraftCommands\Services\CommandUsageDashboard;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminCommandUsageDashboardData;
use App\Http\Data\AdminCommandUsageFiltersData;
use App\Http\Data\AdminCommandUsageRowData;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

final class CommandUsageController extends WebController
{
    use RendersAdminApp;
    use SortsAdminLists;

    private const DEFAULT_RANGE_DAYS = 30;
    private const MAX_RANGE_DAYS = 366;
    private const COMMANDS_PER_PAGE = 25;

    public function index(Request $request, CommandUsageDashboard $dashboard): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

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
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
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

        $from = isset($validated['from']) ? CarbonImmutable::parse($validated['from'], 'UTC') : null;
        $lastDay = isset($validated['to'])
            ? CarbonImmutable::parse($validated['to'], 'UTC')
            : CarbonImmutable::today('UTC')->max($from ?? CarbonImmutable::today('UTC'));

        // Commands are recorded without their slash, but people often type it.
        $command = ltrim($validated['command'] ?? '', '/');

        $filters = new CommandUsageFilters(
            firstDay: $from ?? $lastDay->subDays(self::DEFAULT_RANGE_DAYS - 1),
            lastDay: $lastDay,
            command: $command === '' ? null : $command,
            input: $validated['input'] ?? null,
            player: $validated['player'] ?? null,
            actorType: isset($validated['actor_type']) ? CommandActorType::from($validated['actor_type']) : null,
            outcome: $validated['outcome'] ?? null,
            wasOp: isset($validated['op']) ? $validated['op'] === 'yes' : null,
        );

        if ($filters->days() > self::MAX_RANGE_DAYS) {
            throw ValidationException::withMessages([
                'from' => 'The date range cannot be longer than '.self::MAX_RANGE_DAYS.' days.',
            ]);
        }

        return $filters;
    }
}
