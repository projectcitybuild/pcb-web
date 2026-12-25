<?php

namespace App\Domains\MinecraftWorlds\Services;

use App\Models\MinecraftWorld;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * Minecraft servers know a world by its UUID, while the database refers to it by id.
 */
final class MinecraftWorldResolver
{
    public function idFor(?string $uuid): ?int
    {
        return $uuid === null ? null : $this->idsFor([$uuid])[strtolower($uuid)];
    }

    /**
     * Swaps the world UUID that was submitted for a location with the id of that world.
     *
     * @param  array<string, mixed>  $attributes  Including world_uuid
     * @return array<string, mixed>
     */
    public function withWorldId(array $attributes): array
    {
        return [
            ...Arr::except($attributes, 'world_uuid'),
            'world_id' => $this->idFor($attributes['world_uuid']),
        ];
    }

    /**
     * A world that is not known yet is added with a placeholder name, for staff to change later.
     *
     * @param  iterable<?string>  $uuids
     * @return array<string, int> World ids by lowercase UUID
     */
    public function idsFor(iterable $uuids): array
    {
        $uuids = collect($uuids)
            ->filter()
            ->map(fn (string $uuid): string => strtolower($uuid))
            ->unique()
            ->values();
        $ids = $this->existingIds($uuids);
        $missing = $uuids->reject(fn (string $uuid): bool => $ids->has($uuid))->values();

        if ($missing->isNotEmpty()) {
            $now = now();
            MinecraftWorld::query()->insertOrIgnore($missing
                ->map(fn (string $uuid): array => [
                    'name' => MinecraftWorld::placeholderName($uuid),
                    'uuid' => $uuid,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->all());

            // A locking read also sees a world that another request added after this transaction started.
            $ids = $ids->union($this->existingIds($missing, lock: true));
        }

        return $ids->all();
    }

    /**
     * @param  Collection<int, covariant string>  $uuids
     * @return Collection<string, int>
     */
    private function existingIds(Collection $uuids, bool $lock = false): Collection
    {
        if ($uuids->isEmpty()) {
            return collect();
        }

        return MinecraftWorld::query()
            ->whereIn('uuid', $uuids)
            ->when($lock, fn ($query) => $query->sharedLock())
            ->pluck('id', 'uuid')
            ->mapWithKeys(fn (int $id, string $uuid): array => [strtolower($uuid) => $id]);
    }
}
