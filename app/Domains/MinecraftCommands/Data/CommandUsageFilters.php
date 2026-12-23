<?php

namespace App\Domains\MinecraftCommands\Data;

use App\Core\Utilities\LikePattern;
use App\Models\CommandExecution;
use App\Models\MinecraftPlayer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which command executions the usage dashboard covers. Days are whole UTC days, and both ends are included.
 */
final readonly class CommandUsageFilters
{
    /**
     * Matches executions that the server reported without an outcome.
     */
    public const OUTCOME_NOT_RECORDED = 'not_recorded';

    public function __construct(
        public CarbonImmutable $firstDay,
        public CarbonImmutable $lastDay,
        public ?string $command = null,
        public ?string $input = null,
        public ?string $player = null,
        public ?CommandActorType $actorType = null,
        public ?string $outcome = null,
        public ?bool $wasOp = null,
    ) {}

    public function startsAt(): CarbonImmutable
    {
        return $this->firstDay->startOfDay();
    }

    /**
     * The first moment after the range. A range that includes today stops now, so that it is only compared with the
     * same part of the previous period.
     */
    public function endsAt(): CarbonImmutable
    {
        return $this->lastDay->addDay()->startOfDay()
            ->min(CarbonImmutable::now('UTC')->addSecond())
            ->max($this->startsAt());
    }

    public function days(): int
    {
        return (int) $this->firstDay->startOfDay()->diffInDays($this->lastDay->startOfDay()) + 1;
    }

    /**
     * @return Builder<CommandExecution>
     */
    public function currentPeriod(): Builder
    {
        return $this->executionsBetween($this->startsAt(), $this->endsAt());
    }

    /**
     * The same number of days directly before the range.
     *
     * @return Builder<CommandExecution>
     */
    public function previousPeriod(): Builder
    {
        return $this->executionsBetween(
            $this->startsAt()->subDays($this->days()),
            $this->endsAt()->subDays($this->days()),
        );
    }

    /**
     * @return Builder<CommandExecution>
     */
    private function executionsBetween(CarbonImmutable $from, CarbonImmutable $until): Builder
    {
        return CommandExecution::query()
            ->where('created_at', '>=', $from)
            ->where('created_at', '<', $until)
            ->when($this->command !== null, fn (Builder $query) => $query->where('command_root', $this->command))
            ->when($this->input !== null, fn (Builder $query) => $query->where(
                'command_input',
                'like',
                LikePattern::contains((string) $this->input),
            ))
            ->when($this->player !== null, fn (Builder $query) => $query->whereIn(
                'player_id',
                MinecraftPlayer::query()
                    ->select('id')
                    ->where('alias', 'like', LikePattern::contains((string) $this->player)),
            ))
            ->when($this->actorType !== null, fn (Builder $query) => $query->where('actor_type', $this->actorType))
            ->when($this->outcome !== null, fn (Builder $query) => $this->outcome === self::OUTCOME_NOT_RECORDED
                ? $query->whereNull('outcome')
                : $query->where('outcome', $this->outcome))
            ->when($this->wasOp !== null, fn (Builder $query) => $query->where('was_op', $this->wasOp));
    }
}
