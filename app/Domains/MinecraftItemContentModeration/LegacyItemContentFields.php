<?php

namespace App\Domains\MinecraftItemContentModeration;

/**
 * Splits a single content body into named text fields, for content stored or submitted without them.
 */
final class LegacyItemContentFields
{
    /**
     * @param  array<string, mixed>  $metadata
     * @return array<string, string>
     */
    public static function from(string $contentType, string $content, array $metadata): array
    {
        return match ($contentType) {
            'sign' => collect(explode("\n", $content))
                ->mapWithKeys(fn (string $line, int $index): array => ["sign.lines[{$index}]" => $line])
                ->all(),
            'book' => [
                ...collect(explode("\n", $content))
                    ->mapWithKeys(fn (string $page, int $index): array => ["book.pages[{$index}]" => $page])
                    ->all(),
                ...array_filter([
                    'book.title' => $metadata['title'] ?? null,
                    'book.author' => $metadata['author'] ?? null,
                ], fn (mixed $value): bool => is_string($value)),
            ],
            default => ['item.custom_name' => $content],
        };
    }
}
