<?php

/**
 * Larastan reads column types from the schema dump, but its SQL parser does not know MariaDB's `uuid` type and then
 * silently ignores the whole dump. This gives it a copy with a type that it can parse.
 */
(static function (): void {
    $directory = __DIR__.'/storage/framework/cache/phpstan-schema';
    $target = $directory.'/mariadb-schema.sql';
    $schema = preg_replace(
        '/^(\s*`\w+`) uuid\b/m',
        '$1 char(36)',
        file_get_contents(__DIR__.'/database/schema/mariadb-schema.sql'),
    );

    if (is_file($target) && file_get_contents($target) === $schema) {
        return;
    }
    if (! is_dir($directory)) {
        @mkdir($directory, recursive: true);
    }

    // PHPStan runs this in several processes at once, so the file is replaced in one step.
    $temporary = tempnam($directory, 'tmp');
    file_put_contents($temporary, $schema);
    rename($temporary, $target);
})();
