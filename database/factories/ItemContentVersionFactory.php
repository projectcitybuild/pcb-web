<?php

namespace Database\Factories;

use App\Models\ItemContentVersion;
use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ItemContentVersion>
 */
class ItemContentVersionFactory extends Factory
{
    public function definition(): array
    {
        $content = fake()->sentence();

        return [
            'id' => (string) Str::uuid(),
            'server_id' => Server::factory()->create()->id,
            'content_hash' => fn (array $attributes): string => self::fingerprint($attributes),
            'content_type' => 'book',
            'content' => $content,
            'created_at' => now(),
            'last_seen_at' => now(),
            'occurrence_count' => 1,
            'scan_status' => 'pending',
            'findings' => [],
            'severity' => null,
            'content_expires_at' => null,
            'body_expired_at' => null,
            'updated_at' => now(),
        ];
    }

    /**
     * Matches the fingerprint the model checks on update: the sorted text fields when the version has them,
     * otherwise the content body.
     *
     * @param  array<string, mixed>  $attributes
     */
    private static function fingerprint(array $attributes): string
    {
        $fields = $attributes['content_fields'] ?? null;
        if (is_string($fields)) {
            $fields = json_decode($fields, true, flags: JSON_THROW_ON_ERROR);
        }

        if (! is_array($fields)) {
            return hash('sha256', (string) ($attributes['content'] ?? ''));
        }

        ksort($fields, SORT_STRING);

        return hash('sha256', json_encode($fields, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
