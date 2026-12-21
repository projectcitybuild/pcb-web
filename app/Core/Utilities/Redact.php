<?php

namespace App\Core\Utilities;

class Redact
{
    private const REDACTED_CHAR = '*';

    private function __construct() {}

    /**
     * Redacts emails so that only the first letter and domain are visible
     */
    public static function email(string $email): string
    {
        if ($email === '') {
            return '';
        }

        $atPosition = strrpos($email, '@');
        if ($atPosition === false) {
            return self::redactName($email);
        }

        return self::redactName(substr($email, 0, $atPosition))
            .substr($email, $atPosition);
    }

    private static function redactName(string $name): string
    {
        return substr($name, 0, 1)
            .str_repeat(self::REDACTED_CHAR, max(strlen($name) - 1, 3));
    }
}
