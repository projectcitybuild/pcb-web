<?php

namespace App\Domains\Analytics\Data;

use App\Core\Data\DayRange;
use App\Core\Utilities\LikePattern;
use App\Domains\MinecraftCommands\Data\CommandActorType;
use App\Models\CommandExecution;
use App\Models\MinecraftPlayer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Which command executions the usage dashboard covers.
 */
final readonly class CommandUsageFilters
{
    /**
     * Matches executions that the server reported without an outcome.
     */
    public const OUTCOME_NOT_RECORDED = 'not_recorded';

    public function __construct(
        public DayRange $range,
        public ?string $command = null,
        public ?string $input = null,
        public ?string $player = null,
        public ?CommandActorType $actorType = null,
        public ?string $outcome = null,
        public ?bool $wasOp = null,
    ) {}

    /**
     * @return Builder<CommandExecution>
     */
    public function currentPeriod(): Builder
    {
        return $this->executionsBetween($this->range->startsAt(), $this->range->endsAt());
    }

    /**
     * The same number of days directly before the range. Null if some of its commands are too old to be kept, because
     * its totals would be too low to compare with.
     *
     * @return Builder<CommandExecution>|null
     */
    public function previousPeriod(): ?Builder
    {
        $startsAt = $this->range->startsAt()->subDays($this->range->days());

        if ($startsAt->lt(CommandExecution::keptSince())) {
            return null;
        }

        return $this->executionsBetween($startsAt, $this->range->endsAt()->subDays($this->range->days()));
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
