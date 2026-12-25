<?php

namespace App\Http\Data\Admin\Analyze;

use App\Domains\MinecraftCommands\Data\CommandUsageFilters;
use Spatie\LaravelData\Data;

/**
 * The applied filters, as the form fields that the page shows. An empty string means that a filter is not used.
 */
final class AdminCommandUsageFiltersData extends Data
{
    public function __construct(
        public string $from,
        public string $to,
        public string $command,
        public string $input,
        public string $player,
        public string $actor_type,
        public string $outcome,
        public string $op,
    ) {}

    public static function fromFilters(CommandUsageFilters $filters): self
    {
        return new self(
            from: $filters->range->firstDay->toDateString(),
            to: $filters->range->lastDay->toDateString(),
            command: $filters->command ?? '',
            input: $filters->input ?? '',
            player: $filters->player ?? '',
            actor_type: $filters->actorType->value ?? '',
            outcome: $filters->outcome ?? '',
            op: match ($filters->wasOp) {
                true => 'yes',
                false => 'no',
                null => '',
            },
        );
    }
}
