<?php

/**
 * Converts the mail in EssentialsX userdata files into SQL that imports it into the player mail tables.
 *
 * Player IDs are looked up with the PCB API (GET v3/players/{uuid}). The lookups are saved to a cache file, so the
 * script can be run again without looking up every player again. Players that PCB does not know are created by the
 * SQL, with their EssentialsX name as alias, and their earliest known time as created_at.
 *
 * Legacy mail has only the sender's name, which is not a reliable way to find the sender. Thus legacy mail has no
 * sender player. Link it after the import with: php artisan mail:set-sender {sender_name} {player_id}
 *
 * Broadcasts (/mail sendall, or the same message sent to many players) are not imported.
 *
 * For a player that PCB does not know, mc-api.io is asked whether a Minecraft account has the UUID. A player without
 * an account is skipped: they get no mail, and their own mail is not imported. These requests are made one at a
 * time, with a pause between them, to stay well below the mc-api.io limit of 60 requests per minute. The answers are
 * saved to a cache file too.
 *
 * Run it in the docker-cli container, with the server token in the PCB_API_TOKEN environment variable:
 *
 *   PCB_API_TOKEN=... php scripts/import-essentials-mail.php --api-url=https://api.example.com
 *
 * Options:
 *   --api-url=URL         Base URL of the PCB API (required, unless --dry-run)
 *   --userdata=DIR        Folder of EssentialsX userdata files (default: userdata)
 *   --output=FILE         SQL file to write (default: storage/app/essentials-mail-import.sql)
 *   --cache=FILE          Player ID cache (default: storage/app/essentials-mail-player-ids.json)
 *   --legacy-date=DATE    Received time of legacy mail, which has no time (default: 2021-07-31 00:00:00, UTC)
 *   --concurrency=N       Parallel API requests (default: 8)
 *   --broadcast-min=N     Mail that this many players received is a broadcast, and is skipped (default: 10)
 *   --mc-api-url=URL      Base URL of mc-api.io (default: https://mc-api.io)
 *   --mc-api-cache=FILE   Minecraft account cache (default: storage/app/essentials-mail-minecraft-accounts.json)
 *   --mc-api-delay=MS     Milliseconds between mc-api.io requests, at least 1100 (default: 2000)
 *   --dry-run             Read the mail and show totals, without API requests or SQL
 */

require __DIR__.'/../vendor/autoload.php';

use Symfony\Component\Yaml\Yaml;

const LEGACY_PREFIX = '/^§6\[§r(.*?)§6\] §r(.*)$/su';
const COLOR_CODE = '/§[0-9a-fk-orx]/iu';
const UUID_PATTERN = '/^[0-9a-f]{8}-?[0-9a-f]{4}-?[0-9a-f]{4}-?[0-9a-f]{4}-?[0-9a-f]{12}$/i';
const SUBJECT_LENGTH = 60;

/**
 * /mail sendall gives each copy its own time. Copies of the same message from the same sender belong to one mail,
 * unless more time than this passed between them.
 */
const SEND_GAP_MS = 5 * 60 * 1000;

const ROWS_PER_INSERT = 1000;

/**
 * Times in the EssentialsX timestamps section that show when the player was online. The other times, such as mute and
 * jail, are when a punishment ends.
 */
const ONLINE_TIMESTAMP_KEYS = ['login', 'logout', 'lastteleport', 'lastheal'];

$options = getopt('', ['api-url:', 'userdata:', 'output:', 'cache:', 'legacy-date:', 'concurrency:', 'broadcast-min:', 'mc-api-url:', 'mc-api-cache:', 'mc-api-delay:', 'dry-run']);
$dryRun = array_key_exists('dry-run', $options);
$apiUrl = rtrim($options['api-url'] ?? '', '/');
$token = getenv('PCB_API_TOKEN') ?: '';
$userdataDir = rtrim($options['userdata'] ?? 'userdata', '/');
$outputPath = $options['output'] ?? 'storage/app/essentials-mail-import.sql';
$cachePath = $options['cache'] ?? 'storage/app/essentials-mail-player-ids.json';
$legacyDate = $options['legacy-date'] ?? '2021-07-31 00:00:00';
$concurrency = max(1, (int) ($options['concurrency'] ?? 8));
$mcApiUrl = rtrim($options['mc-api-url'] ?? 'https://mc-api.io', '/');
$mcApiCachePath = $options['mc-api-cache'] ?? 'storage/app/essentials-mail-minecraft-accounts.json';
// Never faster than 1.1 seconds, which is below the mc-api.io limit of 60 requests per minute
$mcApiDelayMs = max(1100, (int) ($options['mc-api-delay'] ?? 2000));

/**
 * EssentialsX has no announcements: staff used /mail sendall, which gives every player a copy. Mail that this many
 * players received is thus a broadcast. Smaller groups are the same message sent to a few players, such as a warning.
 */
$broadcastMinRecipients = max(2, (int) ($options['broadcast-min'] ?? 10));
$scriptStartedAt = microtime(true);

if (! $dryRun && ($apiUrl === '' || $token === '')) {
    fail('Give --api-url, and the server token in the PCB_API_TOKEN environment variable.');
}
if (! is_dir($userdataDir)) {
    fail("Userdata folder not found: {$userdataDir}");
}

// 1. Read every mail, and merge copies of the same mail into one mail with many recipients

logLine('Step 1/5: reading userdata files in '.$userdataDir.'/');

$stats = [
    'files' => 0,
    'files_unreadable' => 0,
    'files_skipped' => 0,
    'entries' => 0,
    'entries_invalid' => 0,
];
/** @var array<string, array{legacy: bool, sender_name: string, sender_uuid: ?string, body: string, order: int, copies: list<array{uuid: string, read: bool, at_ms: ?int}>}> $groups */
$groups = [];
/**
 * What is known of each player, for players that PCB does not know yet.
 *
 * @var array<string, array{alias: ?string, earliest_ms: ?int}> $players
 */
$players = [];

$files = glob("{$userdataDir}/*.yml");
sort($files);
$fileCount = count($files);
$readStartedAt = microtime(true);
logLine("Found {$fileCount} .yml files");
foreach ($files as $fileIndex => $file) {
    if ($fileIndex > 0 && $fileIndex % 2000 === 0) {
        logLine('  Files read: '.progress($fileIndex, $fileCount, $readStartedAt)." ({$stats['entries']} mail items so far)");
    }
    $recipientUuid = basename($file, '.yml');
    if (! preg_match(UUID_PATTERN, $recipientUuid)) {
        $stats['files_skipped']++;
        continue;
    }
    $stats['files']++;
    $recipientUuid = trimUuid($recipientUuid);

    try {
        $data = Yaml::parseFile($file);
    } catch (Throwable $e) {
        $stats['files_unreadable']++;
        logLine("  WARNING: cannot read {$file}: {$e->getMessage()}");
        continue;
    }
    if (! is_array($data)) {
        continue;
    }

    $accountName = $data['last-account-name'] ?? null;
    $onlineTimes = array_filter(
        array_map(fn (string $key): mixed => $data['timestamps'][$key] ?? null, ONLINE_TIMESTAMP_KEYS),
        fn (mixed $time): bool => is_int($time) && $time > 0,
    );
    $players[$recipientUuid] = [
        'alias' => is_string($accountName) && $accountName !== '' ? $accountName : null,
        'earliest_ms' => $onlineTimes === [] ? null : min($onlineTimes),
    ];

    foreach ($data['mail'] ?? [] as $entry) {
        $stats['entries']++;
        $mail = normalizeEntry($entry);
        if ($mail === null) {
            $stats['entries_invalid']++;
            continue;
        }

        $key = $mail['legacy']
            ? 'legacy|'.mb_strtolower($mail['sender_name']).'|'.$mail['body']
            : 'mail|'.$mail['sender_uuid'].'|'.$mail['body'];
        $groups[$key] ??= [
            'legacy' => $mail['legacy'],
            'sender_name' => $mail['sender_name'],
            'sender_uuid' => $mail['sender_uuid'],
            'body' => $mail['body'],
            'order' => count($groups),
            'copies' => [],
        ];
        $groups[$key]['copies'][] = ['uuid' => $recipientUuid, 'read' => ! empty($entry['read']), 'at_ms' => $mail['sent_at_ms']];
    }
}

/**
 * Splits the copies of a message into separate sends, and makes one mail of each send.
 *
 * @var array<string, array{legacy: bool, sender_name: string, sender_uuid: ?string, sent_at_ms: ?int, body: string, order: int, recipients: array<string, array{read: bool, at_ms: ?int}>}> $mails
 */
$mails = [];
foreach ($groups as $key => $group) {
    $copies = $group['copies'];
    usort($copies, fn (array $a, array $b): int => $a['at_ms'] <=> $b['at_ms']);

    $send = 0;
    $previousAtMs = null;
    foreach ($copies as $copy) {
        if ($copy['at_ms'] !== null && $previousAtMs !== null && $copy['at_ms'] - $previousAtMs > SEND_GAP_MS) {
            $send++;
        }
        $previousAtMs = $copy['at_ms'];

        $mailKey = "{$key}|{$send}";
        $mails[$mailKey] ??= [
            'legacy' => $group['legacy'],
            'sender_name' => $group['sender_name'],
            'sender_uuid' => $group['sender_uuid'],
            'sent_at_ms' => $copy['at_ms'],
            'body' => $group['body'],
            'order' => $group['order'],
            'recipients' => [],
        ];

        // A player that has more than one copy has read the mail only if they read every copy
        $existing = $mails[$mailKey]['recipients'][$copy['uuid']] ?? null;
        $mails[$mailKey]['recipients'][$copy['uuid']] = $existing === null ? $copy : [
            'read' => $existing['read'] && $copy['read'],
            'at_ms' => $existing['at_ms'],
        ];
    }
}
unset($groups);
logLine('  Files read: '.progress($fileCount, $fileCount, $readStartedAt)." ({$stats['entries']} mail items, {$stats['entries_invalid']} invalid)");

// 2. Skip broadcasts. Only mail sent to a few players is imported.

logLine("Step 2/5: skipping broadcasts (mail that {$broadcastMinRecipients} or more players received)");
$stats['mails_found'] = count($mails);
$stats['broadcasts_skipped'] = 0;
$stats['broadcast_copies_skipped'] = 0;
foreach ($mails as $mailKey => $mail) {
    if (count($mail['recipients']) >= $broadcastMinRecipients) {
        $stats['broadcasts_skipped']++;
        $stats['broadcast_copies_skipped'] += count($mail['recipients']);
        logLine(sprintf('  Skipped broadcast from %s to %d players: %s', $mail['sender_name'], count($mail['recipients']), mb_strimwidth(preg_replace('/\s+/u', ' ', $mail['body']), 0, 60, '…')));
        unset($mails[$mailKey]);
    }
}
logLine("  {$stats['broadcasts_skipped']} broadcasts skipped ({$stats['broadcast_copies_skipped']} copies), ".count($mails).' mails left');

// A player was online no later than when they received or sent dated mail
foreach ($mails as $mail) {
    foreach ($mail['recipients'] as $uuid => $recipient) {
        $players[$uuid]['earliest_ms'] = earliest($players[$uuid]['earliest_ms'] ?? null, $recipient['at_ms']);
    }
    if ($mail['sender_uuid'] !== null) {
        $players[$mail['sender_uuid']] ??= ['alias' => $mail['sender_name'], 'earliest_ms' => null];
        $players[$mail['sender_uuid']]['earliest_ms'] = earliest($players[$mail['sender_uuid']]['earliest_ms'], $mail['sent_at_ms']);
    }
}

// Oldest first, so that mail IDs follow the order that the mail was sent in
uasort($mails, fn (array $a, array $b): int => [$a['sent_at_ms'] ?? 0, $a['order']] <=> [$b['sent_at_ms'] ?? 0, $b['order']]);

$stats['mails'] = count($mails);
$stats['recipients'] = array_sum(array_map(fn (array $mail): int => count($mail['recipients']), $mails));
$stats['legacy_mails_without_sender'] = count(array_filter($mails, fn (array $mail): bool => $mail['legacy']));

if ($dryRun) {
    logLine('Dry run: stopping before API requests and SQL');
    printStats($stats);
    exit(0);
}

// 3. Look up the player ID of every recipient and sender

logLine("Step 3/5: looking up player IDs at {$apiUrl}");

$uuids = [];
foreach ($mails as $mail) {
    foreach (array_keys($mail['recipients']) as $uuid) {
        $uuids[$uuid] = true;
    }
    if ($mail['sender_uuid'] !== null) {
        $uuids[$mail['sender_uuid']] = true;
    }
}
$playerIds = lookUpPlayerIds(array_keys($uuids), $apiUrl, $token, $cachePath, $concurrency);

// 4. Skip players that PCB does not know and that have no Minecraft account, and their mail

$unknownUuids = array_values(array_filter(array_keys($uuids), fn (string $uuid): bool => ($playerIds[$uuid] ?? null) === null));
logLine('Step 4/5: asking mc-api.io whether the '.count($unknownUuids).' players that PCB does not know have a Minecraft account');
$accountExists = checkMinecraftAccounts($unknownUuids, $mcApiUrl, $mcApiCachePath, $mcApiDelayMs);

/** @var array<string, true> $noAccount */
$noAccount = [];
foreach ($unknownUuids as $uuid) {
    if (! $accountExists[$uuid]) {
        $noAccount[$uuid] = true;
        logLine("  No Minecraft account: {$uuid} (".($players[$uuid]['alias'] ?? 'no name').'). Skipping this player');
    }
}

$stats['players_without_account'] = count($noAccount);
$stats['mails_skipped_sender_without_account'] = 0;
$stats['mails_skipped_no_recipients_left'] = 0;
$stats['recipients_skipped_without_account'] = 0;
foreach ($mails as $mailKey => $mail) {
    if ($mail['sender_uuid'] !== null && isset($noAccount[$mail['sender_uuid']])) {
        $stats['mails_skipped_sender_without_account']++;
        unset($mails[$mailKey]);

        continue;
    }

    $recipients = array_diff_key($mail['recipients'], $noAccount);
    $stats['recipients_skipped_without_account'] += count($mail['recipients']) - count($recipients);
    if ($recipients === []) {
        $stats['mails_skipped_no_recipients_left']++;
        unset($mails[$mailKey]);

        continue;
    }
    $mails[$mailKey]['recipients'] = $recipients;
}

// Only players that still have mail to receive or send are created
$uuids = [];
foreach ($mails as $mail) {
    foreach (array_keys($mail['recipients']) as $uuid) {
        $uuids[$uuid] = true;
    }
    if ($mail['sender_uuid'] !== null) {
        $uuids[$mail['sender_uuid']] = true;
    }
}
logLine("  Skipped {$stats['players_without_account']} players without an account: {$stats['mails_skipped_sender_without_account']} mails that they sent, {$stats['recipients_skipped_without_account']} copies that they received ({$stats['mails_skipped_no_recipients_left']} mails had no recipients left). ".count($mails).' mails left');

// 5. Write the SQL

logLine("Step 5/5: writing {$outputPath}");
$output = fopen($outputPath, 'w') ?: fail("Cannot write {$outputPath}");
$stats['players_created'] = 0;
$stats['players_created_without_time'] = 0;
$stats['mails_written'] = 0;
$stats['recipients_written'] = 0;

// Create the players that PCB does not know. A player that joins the server before this file runs is kept as is.
$newPlayerRows = [];
foreach (array_keys($uuids) as $uuid) {
    if (($playerIds[$uuid] ?? null) !== null) {
        continue;
    }
    $earliestMs = $players[$uuid]['earliest_ms'] ?? null;
    $createdAt = $earliestMs === null ? 'NULL' : sqlString(gmdate('Y-m-d H:i:s', intdiv(min($earliestMs, time() * 1000), 1000)));
    $alias = $players[$uuid]['alias'] ?? null;
    $newPlayerRows[] = sprintf(
        '(%s, %s, %s, %s)',
        sqlString($uuid),
        $alias === null ? 'NULL' : sqlString(mb_substr($alias, 0, 191)),
        $createdAt,
        $createdAt,
    );
    $stats['players_created']++;
    if ($earliestMs === null) {
        $stats['players_created_without_time']++;
    }
}
foreach (array_chunk($newPlayerRows, ROWS_PER_INSERT) as $chunk) {
    fwrite($output, "INSERT INTO players (uuid, alias, created_at, updated_at) VALUES\n".implode(",\n", $chunk)."\nON DUPLICATE KEY UPDATE id = id;\n");
}
fwrite($output, "\n");
logLine("  {$stats['players_created']} players to create, that PCB does not know");

$mailCount = count($mails);
$writeStartedAt = microtime(true);
$legacyTime = gmdate('Y-m-d H:i:s', strtotime($legacyDate.' UTC') ?: fail("Invalid --legacy-date: {$legacyDate}"));
foreach ($mails as $mail) {
    $recipientRows = [];
    $sentAt = $mail['sent_at_ms'] === null ? $legacyTime : gmdate('Y-m-d H:i:s', intdiv($mail['sent_at_ms'], 1000));

    foreach ($mail['recipients'] as $uuid => $recipient) {
        $playerId = playerIdSql($uuid, $playerIds);
        // EssentialsX does not keep the time that mail was read, so it was read when received
        $receivedAt = $recipient['at_ms'] === null ? $legacyTime : gmdate('Y-m-d H:i:s', intdiv($recipient['at_ms'], 1000));
        $readAt = $recipient['read'] ? "'{$receivedAt}'" : 'NULL';
        $recipientRows[] = "(@mail_id, {$playerId}, {$readAt}, '{$receivedAt}', '{$receivedAt}', '{$receivedAt}')";
    }

    $senderPlayerId = $mail['sender_uuid'] === null ? null : playerIdSql($mail['sender_uuid'], $playerIds);

    fwrite($output, sprintf(
        "INSERT INTO player_mails (sender_player_id, sender_name, created_by_account_id, category, subject, body, created_at, updated_at) VALUES (%s, %s, NULL, 'direct', %s, %s, '%s', '%s');\nSET @mail_id = LAST_INSERT_ID();\n",
        $senderPlayerId ?? 'NULL',
        sqlString(mb_substr($mail['sender_name'], 0, 191)),
        sqlString(escapeMiniMessage(subjectFor($mail['body']))),
        sqlString(escapeMiniMessage($mail['body'])),
        $sentAt,
        $sentAt,
    ));
    foreach (array_chunk($recipientRows, ROWS_PER_INSERT) as $chunk) {
        fwrite($output, "INSERT INTO player_mail_recipients (mail_id, player_id, read_at, received_at, created_at, updated_at) VALUES\n".implode(",\n", $chunk).";\n");
    }
    fwrite($output, "\n");

    $stats['mails_written']++;
    $stats['recipients_written'] += count($recipientRows);
    if ($stats['mails_written'] % 250 === 0) {
        logLine('  Mails written: '.progress($stats['mails_written'], $mailCount, $writeStartedAt));
    }
}
fclose($output);
logLine('  Mails written: '.progress($stats['mails_written'], $mailCount, $writeStartedAt)." ({$stats['recipients_written']} recipients)");

// The totals are only known after the mail is written, so add the header now
$header = "-- Import of EssentialsX mail into player_mails and player_mail_recipients.\n"
    ."-- Players that PCB does not know are created first. created_at is the earliest time that they were seen.\n"
    .'-- Generated '.gmdate('Y-m-d H:i:s')." UTC by scripts/import-essentials-mail.php from {$userdataDir}/.\n"
    ."-- Run this file once only: a second run imports every mail again.\n"
    ."-- Times are UTC. Legacy mail has no time, so it is received at {$legacyTime}.\n"
    .'-- '.implode("\n-- ", array_map(fn (string $key, int $value): string => "{$key}: {$value}", array_keys($stats), $stats))."\n\n"
    ."SET NAMES utf8mb4;\nSTART TRANSACTION;\n\n";
prependAndAppend($outputPath, $header, "COMMIT;\n");

logLine(sprintf('Done in %s. Wrote %s (%.1f MB)', duration(microtime(true) - $scriptStartedAt), $outputPath, filesize($outputPath) / 1048576));
printStats($stats);

/**
 * @return array{legacy: bool, sender_name: string, sender_uuid: ?string, sent_at_ms: ?int, body: string}|null
 */
function normalizeEntry(mixed $entry): ?array
{
    if (! is_array($entry) || ! is_string($entry['message'] ?? null)) {
        return null;
    }

    if (! empty($entry['legacy'])) {
        if (! preg_match(LEGACY_PREFIX, $entry['message'], $matches)) {
            return null;
        }
        $senderName = $matches[1];
        $message = $matches[2];
        $senderUuid = null;
        $sentAtMs = null;
    } else {
        $senderName = (string) ($entry['sender-name'] ?? '');
        $message = $entry['message'];
        $senderUuid = is_string($entry['sender-uuid'] ?? null) && preg_match(UUID_PATTERN, $entry['sender-uuid'])
            ? trimUuid($entry['sender-uuid'])
            : null;
        $sentAtMs = is_int($entry['timestamp'] ?? null) && $entry['timestamp'] > 0 ? $entry['timestamp'] : null;
    }

    $senderName = trim(preg_replace(COLOR_CODE, '', $senderName));
    $body = trim(preg_replace(COLOR_CODE, '', $message));
    if ($body === '') {
        return null;
    }

    return [
        'legacy' => $sentAtMs === null,
        'sender_name' => $senderName === '' ? 'Unknown' : $senderName,
        'sender_uuid' => $senderUuid,
        'sent_at_ms' => $sentAtMs,
        'body' => $body,
    ];
}

/**
 * The player's ID, or for a player that this file creates, a query for the ID.
 *
 * @param  array<string, int|null>  $playerIds
 */
function playerIdSql(string $uuid, array $playerIds): string
{
    return (string) ($playerIds[$uuid] ?? '(SELECT id FROM players WHERE uuid = '.sqlString($uuid).')');
}

function earliest(?int $a, ?int $b): ?int
{
    return $a === null ? $b : ($b === null ? $a : min($a, $b));
}

/**
 * EssentialsX mail has no subject, so the start of the message is used.
 */
function subjectFor(string $body): string
{
    $text = preg_replace('/\s+/u', ' ', $body);
    if (mb_strlen($text) <= SUBJECT_LENGTH) {
        return $text;
    }

    $cut = mb_substr($text, 0, SUBJECT_LENGTH - 1);
    $lastSpace = mb_strrpos($cut, ' ');
    if ($lastSpace !== false && $lastSpace > SUBJECT_LENGTH / 2) {
        $cut = mb_substr($cut, 0, $lastSpace);
    }

    return rtrim($cut, ' ,.;:-').'…';
}

/**
 * Mail is shown with MiniMessage. EssentialsX mail is plain text, so tag characters must show as they are.
 */
function escapeMiniMessage(string $text): string
{
    return str_replace(['\\', '<'], ['\\\\', '\\<'], $text);
}

/**
 * A MySQL string literal. Requires that NO_BACKSLASH_ESCAPES is off, which is the default.
 */
function sqlString(string $value): string
{
    return "'".strtr($value, [
        '\\' => '\\\\',
        "\0" => '\\0',
        "\n" => '\\n',
        "\r" => '\\r',
        "'" => "\\'",
        '"' => '\\"',
        "\x1a" => '\\Z',
    ])."'";
}

function trimUuid(string $uuid): string
{
    return strtolower(str_replace('-', '', $uuid));
}

/**
 * @param  list<string>  $uuids
 * @return array<string, int|null> Player ID for each UUID, or null if PCB does not know the player
 */
function lookUpPlayerIds(array $uuids, string $apiUrl, string $token, string $cachePath, int $concurrency): array
{
    $cache = is_file($cachePath) ? json_decode(file_get_contents($cachePath), true) ?? [] : [];
    $pending = array_values(array_filter($uuids, fn (string $uuid): bool => ! array_key_exists($uuid, $cache)));
    $total = count($pending);
    logLine('  '.count($uuids).' players: '.(count($uuids) - $total)." cached in {$cachePath}, {$total} to look up");
    $startedAt = microtime(true);
    $found = 0;
    $notFound = 0;

    $attempts = [];
    $multi = curl_multi_init();
    $active = [];
    $done = 0;

    $start = function (string $uuid) use ($apiUrl, $token, $multi, &$active): void {
        $handle = curl_init("{$apiUrl}/v3/players/{$uuid}");
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ["Authorization: Bearer {$token}", 'Accept: application/json'],
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HEADER => true,
        ]);
        curl_multi_add_handle($multi, $handle);
        $active[(int) $handle] = [$handle, $uuid];
    };

    while ($pending !== [] || $active !== []) {
        while (count($active) < $concurrency && $pending !== []) {
            $start(array_shift($pending));
        }

        curl_multi_exec($multi, $running);
        curl_multi_select($multi, 1.0);

        while ($info = curl_multi_info_read($multi)) {
            $handle = $info['handle'];
            [, $uuid] = $active[(int) $handle];
            unset($active[(int) $handle]);

            $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
            $response = (string) curl_multi_getcontent($handle);
            $error = curl_error($handle);
            curl_multi_remove_handle($multi, $handle);

            if ($status === 200) {
                $json = json_decode(substr($response, $headerSize), true);
                $id = $json['data']['id'] ?? $json['id'] ?? null;
                if (! is_int($id)) {
                    fail("Unexpected response for {$uuid}: ".substr($response, $headerSize, 200));
                }
                $cache[$uuid] = $id;
                $found++;
            } elseif ($status === 404) {
                $cache[$uuid] = null;
                $notFound++;
            } elseif ($status === 401 || $status === 403) {
                saveCache($cachePath, $cache);
                fail("The API refused the token (HTTP {$status}).");
            } else {
                // Rate limits, server errors and network errors are tried again, with a longer wait each time
                $attempts[$uuid] = ($attempts[$uuid] ?? 0) + 1;
                if ($attempts[$uuid] > 5) {
                    saveCache($cachePath, $cache);
                    fail("Failed to look up {$uuid} (HTTP {$status} {$error}). Run the script again to continue.");
                }
                preg_match('/^Retry-After:\s*(\d+)/mi', substr($response, 0, $headerSize), $retryAfter);
                $waitSeconds = (int) ($retryAfter[1] ?? 2 ** $attempts[$uuid]);
                logLine("  WARNING: {$uuid} failed (HTTP {$status}".($error === '' ? '' : ", {$error}")."). Attempt {$attempts[$uuid]} of 5, trying again in {$waitSeconds}s");
                sleep($waitSeconds);
                $pending[] = $uuid;
                continue;
            }

            $done++;
            if ($done % 250 === 0) {
                logLine('  Looked up: '.progress($done, $total, $startedAt)." ({$found} found, {$notFound} not found)");
            }
            if ($done % 500 === 0) {
                saveCache($cachePath, $cache);
            }
        }
    }
    curl_multi_close($multi);
    saveCache($cachePath, $cache);
    if ($total > 0) {
        logLine('  Looked up: '.progress($done, $total, $startedAt)." ({$found} found, {$notFound} not found)");
    }

    return $cache;
}

/**
 * Asks mc-api.io whether a Minecraft account has each UUID, one request at a time with a pause between requests.
 *
 * @param  list<string>  $uuids  UUIDs without dashes
 * @return array<string, bool> For each UUID, whether a Minecraft account has it
 */
function checkMinecraftAccounts(array $uuids, string $mcApiUrl, string $cachePath, int $delayMs): array
{
    $cache = is_file($cachePath) ? json_decode(file_get_contents($cachePath), true) ?? [] : [];
    $pending = array_values(array_filter($uuids, fn (string $uuid): bool => ! array_key_exists($uuid, $cache)));
    $total = count($pending);
    logLine('  '.count($uuids).' players: '.(count($uuids) - $total)." cached in {$cachePath}, {$total} to ask about");
    if ($total > 0) {
        logLine(sprintf('  One request every %.1fs, so this takes about %s', $delayMs / 1000, duration($total * $delayMs / 1000)));
    }

    $startedAt = microtime(true);
    $exists = 0;
    $missing = 0;
    foreach ($pending as $index => $uuid) {
        if ($index > 0) {
            usleep($delayMs * 1000);
        }

        for ($attempt = 1; ; $attempt++) {
            $handle = curl_init("{$mcApiUrl}/name/".dashUuid($uuid));
            curl_setopt_array($handle, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HEADER => true,
            ]);
            $response = (string) curl_exec($handle);
            $status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $headerSize = curl_getinfo($handle, CURLINFO_HEADER_SIZE);
            $error = curl_error($handle);

            if ($status === 200) {
                $json = json_decode(substr($response, $headerSize), true);
                if (! is_string($json['uuid'] ?? null) || trimUuid($json['uuid']) !== $uuid) {
                    saveCache($cachePath, $cache);
                    fail("Unexpected mc-api.io response for {$uuid}: ".substr($response, $headerSize, 200));
                }
                $cache[$uuid] = true;
                $exists++;
                break;
            }
            if ($status === 404) {
                $cache[$uuid] = false;
                $missing++;
                break;
            }

            // Rate limits, server errors and network errors are tried again, with a longer wait each time
            if ($attempt >= 5) {
                saveCache($cachePath, $cache);
                fail("Failed to ask mc-api.io about {$uuid} (HTTP {$status} {$error}). Run the script again to continue.");
            }
            preg_match('/^Retry-After:\s*(\d+)/mi', substr($response, 0, $headerSize), $retryAfter);
            $waitSeconds = max((int) ($retryAfter[1] ?? 0), 5 * 2 ** ($attempt - 1));
            logLine("  WARNING: mc-api.io answered HTTP {$status}".($error === '' ? '' : " ({$error})")." for {$uuid}. Attempt {$attempt} of 5, trying again in {$waitSeconds}s");
            sleep($waitSeconds);
        }

        $done = $index + 1;
        if ($done % 25 === 0 || $done === $total) {
            saveCache($cachePath, $cache);
            logLine('  Asked mc-api.io: '.progress($done, $total, $startedAt)." ({$exists} have an account, {$missing} do not)");
        }
    }

    return array_combine($uuids, array_map(fn (string $uuid): bool => $cache[$uuid], $uuids));
}

function dashUuid(string $uuid): string
{
    return substr($uuid, 0, 8).'-'.substr($uuid, 8, 4).'-'.substr($uuid, 12, 4).'-'.substr($uuid, 16, 4).'-'.substr($uuid, 20);
}

/**
 * @param  array<string, int|null>  $cache
 */
function saveCache(string $path, array $cache): void
{
    file_put_contents($path, json_encode($cache));
}

function prependAndAppend(string $path, string $header, string $footer): void
{
    $temporaryPath = $path.'.tmp';
    $temporary = fopen($temporaryPath, 'w');
    $source = fopen($path, 'r');
    fwrite($temporary, $header);
    stream_copy_to_stream($source, $temporary);
    fwrite($temporary, $footer);
    fclose($source);
    fclose($temporary);
    rename($temporaryPath, $path);
}

/**
 * @param  array<string, int>  $stats
 */
function printStats(array $stats): void
{
    foreach ($stats as $key => $value) {
        echo str_pad($key, 40).$value."\n";
    }
}

function fail(string $message): never
{
    fwrite(STDERR, '['.gmdate('H:i:s')."] ERROR: {$message}\n");
    exit(1);
}

function logLine(string $message): void
{
    echo '['.gmdate('H:i:s')."] {$message}\n";
}

/**
 * For example "1200 / 4800 (25%), 30s elapsed, about 1m 30s left".
 */
function progress(int $done, int $total, float $startedAt): string
{
    $elapsed = microtime(true) - $startedAt;
    $text = sprintf('%d / %d (%d%%), %s elapsed', $done, $total, $total === 0 ? 100 : intdiv($done * 100, $total), duration($elapsed));
    if ($done > 0 && $done < $total) {
        $text .= ', about '.duration($elapsed / $done * ($total - $done)).' left';
    }

    return $text;
}

function duration(float $seconds): string
{
    $seconds = (int) round($seconds);

    return $seconds < 60 ? "{$seconds}s" : intdiv($seconds, 60).'m '.($seconds % 60).'s';
}
