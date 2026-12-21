<?php

namespace App\Core\Utilities;

final class LikePattern
{
    private function __construct() {}

    /**
     * Builds a LIKE pattern matching values that contain the given text. The text's own % and _ characters, and the
     * backslash that escapes them, are matched literally rather than as wildcards.
     */
    public static function contains(string $text): string
    {
        return '%'.addcslashes($text, '\\%_').'%';
    }
}
