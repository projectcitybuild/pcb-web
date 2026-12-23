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

    /**
     * Redacts every email address inside free text, and leaves the rest as it is
     */
    public static function emailsIn(string $text): string
    {
        return preg_replace_callback(
            '/[^\s@<>()\[\],;:"]+@[^\s@<>()\[\],;:"]+/u',
            fn (array $match): string => self::email($match[0]),
            $text,
        ) ?? '';
    }

    private static function redactName(string $name): string
    {
        return substr($name, 0, 1)
            .str_repeat(self::REDACTED_CHAR, max(strlen($name) - 1, 3));
    }
}
