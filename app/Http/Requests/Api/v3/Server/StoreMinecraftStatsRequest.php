<?php

namespace App\Http\Requests\Api\v3\Server;

use App\Http\Data\Api\v3\Server\MinecraftPlayerStatsData;
use Illuminate\Foundation\Http\FormRequest;

final class StoreMinecraftStatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The largest value the smallest stat column (a signed INT) can hold. A larger increment could never be applied,
     * so its event would fail on every retry.
     */
    private const int MAX_INCREMENT = 2147483647;

    public function rules(): array
    {
        return [
            'event_id' => ['required', 'uuid'],
            'event_type' => ['required', 'string', 'in:minecraft.player_stats'],
            'payload' => ['required', 'array:players'],
            /**
             * @var array<string, MinecraftPlayerStatsData>
             */
            'players' => ['required', 'array'],
            /** @ignoreParam */
            'players.*.afk_time' => ['sometimes', 'integer', 'gte:0', 'lte:'.self::MAX_INCREMENT],
            /** @ignoreParam */
            'players.*.blocks_placed' => ['sometimes', 'integer', 'gte:0', 'lte:'.self::MAX_INCREMENT],
            /** @ignoreParam */
            'players.*.blocks_destroyed' => ['sometimes', 'integer', 'gte:0', 'lte:'.self::MAX_INCREMENT],
            /** @ignoreParam */
            'players.*.blocks_travelled' => ['sometimes', 'integer', 'gte:0', 'lte:'.self::MAX_INCREMENT],
            /** @ignoreParam */
            'players.*.deaths' => ['sometimes', 'integer', 'gte:0', 'lte:'.self::MAX_INCREMENT],
            /** @ignoreParam */
            'players.*.mob_kills' => ['sometimes', 'integer', 'gte:0', 'lte:'.self::MAX_INCREMENT],
            /** @ignoreParam */
            'players.*.player_kills' => ['sometimes', 'integer', 'gte:0', 'lte:'.self::MAX_INCREMENT],
        ];
    }

    public function validationData(): array
    {
        $data = parent::validationData();

        if (is_array($data['payload'] ?? null)) {
            return array_merge($data, $data['payload']);
        }

        return $data;
    }

    /**
     * @return array<string, MinecraftPlayerStatsData>
     */
    public function playerStats(): array
    {
        return collect($this->validated('players'))
            ->map(fn (array $stats) => MinecraftPlayerStatsData::from($stats))
            ->all();
    }
}
