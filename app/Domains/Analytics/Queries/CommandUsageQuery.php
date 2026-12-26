<?php

namespace App\Domains\Analytics\Queries;

use App\Domains\Analytics\Data\CommandUsageFilters;
use App\Domains\MinecraftCommands\Data\CommandExecutionOutcome;
use App\Models\CommandExecution;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class CommandUsageQuery
{
    private const COMMAND_OPTION_LIMIT = 500;

    /**
     * Ranges longer than these many days use wider columns, so that the graph stays readable.
     */
    private const MAX_DAYS_BY_HOUR = 2;

    private const MAX_DAYS_BY_DAY = 92;

    /**
     * @return array{
     *     summary: array{current: array{executions: int, commands: int}, previous: array{executions: int, commands: int}|null},
     *     interval: 'hour'|'day'|'week',
     *     timeline: list<array{start: string, executions: int}>,
     *     actorTypes: list<array{actorType: string, executions: int}>,
     * }
     */
    public function forFilters(CommandUsageFilters $filters): array
    {
        $previousPeriod = $filters->previousPeriod();

        return [
            'summary' => [
                'current' => $this->summary($filters->currentPeriod()),
                'previous' => $previousPeriod === null ? null : $this->summary($previousPeriod),
            ],
            ...$this->timeline($filters),
            'actorTypes' => $this->actorTypes($filters),
        ];
    }

    /**
     * One row per command.
     *
     * @param  'command_root'|'executions'|'players'|'op_executions'|'failures'|'last_used_at'  $sortColumn
     * @param  'asc'|'desc'  $sortDirection
     * @return LengthAwarePaginator<int, object>
     */
    public function commands(
        CommandUsageFilters $filters,
        string $sortColumn,
        string $sortDirection,
        int $perPage,
    ): LengthAwarePaginator {
        return $filters->currentPeriod()
            ->selectRaw(
                'command_root, COUNT(*) AS executions, COUNT(DISTINCT player_id) AS players, '
                    .'SUM(was_op) AS op_executions, SUM(CASE WHEN outcome = ? THEN 1 ELSE 0 END) AS failures, '
                    .'MAX(created_at) AS last_used_at',
                [CommandExecutionOutcome::FAILURE->value],
            )
            ->groupBy('command_root')
            ->orderBy($sortColumn, $sortDirection)
            ->when($sortColumn !== 'command_root', fn (Builder $query) => $query->orderBy('command_root'))
            ->toBase()
            ->paginate($perPage);
    }

    /**
     * Every recorded command, to suggest while filtering.
     *
     * @return list<string>
     */
    public function commandOptions(): array
    {
        return CommandExecution::query()
            ->distinct()
            ->orderBy('command_root')
            ->limit(self::COMMAND_OPTION_LIMIT)
            ->pluck('command_root')
            ->values()
            ->all();
    }

    /**
     * @param  Builder<CommandExecution>  $query
     * @return array{executions: int, commands: int}
     */
    private function summary(Builder $query): array
    {
        $totals = $query
            ->selectRaw(
                'COUNT(*) AS executions, COUNT(DISTINCT command_root) AS commands',
            )
            ->toBase()
            ->first();

        return [
            'executions' => (int) ($totals->executions ?? 0),
            'commands' => (int) ($totals->commands ?? 0),
        ];
    }

    /**
     * Executions per hour, day or week, including the periods without any.
     *
     * @return array{interval: 'hour'|'day'|'week', timeline: list<array{start: string, executions: int}>}
     */
    private function timeline(CommandUsageFilters $filters): array
    {
        [$interval, $bucketSeconds] = match (true) {
            $filters->range->days() <= self::MAX_DAYS_BY_HOUR => ['hour', 60 * 60],
            $filters->range->days() <= self::MAX_DAYS_BY_DAY => ['day', 24 * 60 * 60],
            default => ['week', 7 * 24 * 60 * 60],
        };
        $startsAt = $filters->range->startsAt();
        $bucketCount = (int) ceil(($filters->range->endsAt()->getTimestamp() - $startsAt->getTimestamp()) / $bucketSeconds);

        $rows = $filters->currentPeriod()
            ->selectRaw(
                'FLOOR((UNIX_TIMESTAMP(created_at) - ?) / ?) AS bucket, COUNT(*) AS executions',
                [$startsAt->getTimestamp(), $bucketSeconds],
            )
            ->groupBy('bucket')
            ->toBase()
            ->get()
            ->keyBy(fn (object $row): int => (int) $row->bucket);

        $buckets = [];

        for ($index = 0; $index < $bucketCount; $index++) {
            $start = $startsAt->addSeconds($index * $bucketSeconds);

            $buckets[] = [
                'start' => $interval === 'hour' ? $start->toIso8601String() : $start->toDateString(),
                'executions' => (int) ($rows->get($index)->executions ?? 0),
            ];
        }

        return ['interval' => $interval, 'timeline' => $buckets];
    }

    /**
     * @return list<array{actorType: string, executions: int}>
     */
    private function actorTypes(CommandUsageFilters $filters): array
    {
        return $filters->currentPeriod()
            ->selectRaw('actor_type, COUNT(*) AS executions')
            ->groupBy('actor_type')
            ->orderByDesc('executions')
            ->orderBy('actor_type')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'actorType' => $row->actor_type,
                'executions' => (int) $row->executions,
            ])
            ->values()
            ->all();
    }
}
