<?php

namespace App\Domains\MinecraftCommands\Queries;

use App\Core\Utilities\LikePattern;
use App\Models\CommandExecution;
use Illuminate\Database\Eloquent\Builder;

final class CommandExecutionListQuery
{
    /**
     * Unsorted, so the caller can apply its own order and pagination.
     *
     * @param  array{search?: string|null, actor_type?: string|null, outcome?: string|null}  $filters
     * @return Builder<CommandExecution>
     */
    public function filtered(array $filters): Builder
    {
        return CommandExecution::query()
            ->with(['player:id,uuid,alias', 'world:id,uuid'])
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(
                fn ($query) => $query
                    ->where('command_root', 'like', LikePattern::contains($search))
                    ->orWhere('command_input', 'like', LikePattern::contains($search))
                    ->orWhereHas('player', fn ($query) => $query->where('alias', 'like', LikePattern::contains($search)))
            ))
            ->when($filters['actor_type'] ?? null, fn ($query, string $actorType) => $query->where('actor_type', $actorType))
            ->when($filters['outcome'] ?? null, fn ($query, string $outcome) => $query->where('outcome', $outcome));
    }
}
