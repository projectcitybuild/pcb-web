<?php

namespace App\Core\Domains\Discord\Data;

/**
 * Discord rejects a whole webhook message when any text exceeds its limit, so values are shortened to fit.
 *
 * @see https://discord.com/developers/docs/resources/message#embed-object-embed-limits
 */
final class DiscordTextLimit
{
    public const int CONTENT = 2000;
    public const int THREAD_NAME = 100;
    public const int EMBED_TITLE = 256;
    public const int EMBED_DESCRIPTION = 4096;
    public const int FIELD_NAME = 256;
    public const int FIELD_VALUE = 1024;
    public const int AUTHOR_NAME = 256;
    private const string ELLIPSIS = '...';

    private function __construct() {}

    /**
     * Shortens the value to at most $limit characters, ending it with an ellipsis when it was cut.
     */
    public static function apply(?string $value, int $limit): ?string
    {
        if ($value === null || mb_strlen($value, 'UTF-8') <= $limit) {
            return $value;
        }

        return mb_substr($value, 0, $limit - mb_strlen(self::ELLIPSIS), 'UTF-8').self::ELLIPSIS;
    }
}
