<?php

use App\Domains\Backup\Notifications\BackupHasFailedNotification;
use App\Domains\Backup\Notifications\BackupWasSuccessfulNotification;
use App\Domains\Backup\Notifications\CleanupHasFailedNotification;
use App\Domains\Backup\Notifications\CleanupWasSuccessfulNotification;
use App\Domains\Backup\Notifications\HealthyBackupWasFoundNotification;
use App\Domains\Backup\Notifications\UnhealthyBackupWasFoundNotification;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\Config\Config;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\BackupWasSuccessful;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\CleanupWasSuccessful;
use Spatie\Backup\Events\HealthyBackupWasFound;
use Spatie\Backup\Events\UnhealthyBackupWasFound;

const BACKUP_WEBHOOK_URL = 'https://discord.test/api/webhooks/backups';

/**
 * Configures the backup notifiable and a backup disk holding two backups of 2 KB and 4 KB.
 */
function configureBackupNotifications(): void
{
    config([
        'app.name' => 'PCB',
        'app.timezone' => 'UTC',
        'backup.notifications.discord.webhook_url' => BACKUP_WEBHOOK_URL,
        'backup.notifications.discord.username' => 'pcb-backups',
    ]);
    // The package snapshots its config into a scoped instance, which the first test's migration run has already resolved
    app()->forgetInstance(Config::class);
    Storage::fake('backup');
    Storage::disk('backup')->put('pcb-site/2026-12-20-02-00-00.zip', str_repeat('a', 2048));
    Storage::disk('backup')->put('pcb-site/2026-12-21-02-00-00.zip', str_repeat('b', 4096));
    Http::fake([
        BACKUP_WEBHOOK_URL.'*' => Http::response(['id' => '1', 'channel_id' => '2']),
    ]);
}

/**
 * @return array<string, mixed>
 */
function sentBackupEmbed(): array
{
    Http::assertSentCount(1);

    $request = Http::recorded()->sole()[0];

    expect($request->url())->toBe(BACKUP_WEBHOOK_URL.'?wait=true');

    return $request['embeds'][0];
}

/**
 * @param  array<string, mixed>  $embed
 * @return array<string, string>
 */
function backupEmbedFields(array $embed): array
{
    return collect($embed['fields'])->mapWithKeys(fn (array $field) => [$field['name'] => $field['value']])->all();
}

$backupDestinationFields = [
    'Application name' => 'PCB (testing)',
    'Backup name' => 'pcb-site',
    'Disk' => 'backup',
    'Newest backup size' => '4 KB',
    'Number of backups' => '2',
    'Total storage used' => '6 KB',
    'Newest backup date' => '2026/12/21 02:00:00',
    'Oldest backup date' => '2026/12/20 02:00:00',
];

it('posts a successful backup to the backup Discord webhook with the destination summary', function () use ($backupDestinationFields) {
    configureBackupNotifications();

    event(new BackupWasSuccessful(diskName: 'backup', backupName: 'pcb-site'));

    $embed = sentBackupEmbed();
    expect($embed['title'])->toBe('Successful new backup!')
        ->and($embed['color'])->toBe(hexdec('0b6623'))
        ->and($embed['author']['name'])->toBe('pcb-backups')
        ->and(backupEmbedFields($embed))->toBe($backupDestinationFields);
});

it('posts a successful cleanup to the backup Discord webhook with the destination summary', function () use ($backupDestinationFields) {
    configureBackupNotifications();

    event(new CleanupWasSuccessful(diskName: 'backup', backupName: 'pcb-site'));

    $embed = sentBackupEmbed();
    expect($embed['title'])->toBe('Clean up of backups successful!')
        ->and($embed['color'])->toBe(hexdec('0b6623'))
        ->and(backupEmbedFields($embed))->toBe($backupDestinationFields);
});

it('posts a healthy backup check to the backup Discord webhook with the destination summary', function () use ($backupDestinationFields) {
    configureBackupNotifications();

    event(new HealthyBackupWasFound(diskName: 'backup', backupName: 'pcb-site'));

    $embed = sentBackupEmbed();
    expect($embed['title'])->toBe('The backups for PCB (testing) are healthy')
        ->and($embed['color'])->toBe(hexdec('0b6623'))
        ->and(backupEmbedFields($embed))->toBe($backupDestinationFields);
});

it('posts a failure to the backup Discord webhook with the exception message', function (object $event, string $title) {
    configureBackupNotifications();

    event($event);

    $embed = sentBackupEmbed();
    expect($embed['title'])->toBe($title)
        ->and($embed['color'])->toBe(hexdec('e32929'))
        ->and(backupEmbedFields($embed))->toBe(['Exception message' => 'mysqldump: Got error 2002']);
})->with([
    'failed backup' => fn () => [
        new BackupHasFailed(new RuntimeException('mysqldump: Got error 2002'), 'backup', 'pcb-site'),
        'Failed backup of PCB (testing)',
    ],
    'failed cleanup' => fn () => [
        new CleanupHasFailed(new RuntimeException('mysqldump: Got error 2002'), 'backup', 'pcb-site'),
        'Cleaning up the backups of PCB (testing) failed.',
    ],
]);

it('does not post to Discord when no backup webhook is configured', function () {
    configureBackupNotifications();
    config(['backup.notifications.discord.webhook_url' => '']);

    event(new BackupWasSuccessful(diskName: 'backup', backupName: 'pcb-site'));

    Http::assertNothingSent();
});

it('renders the backup mail with the destination summary', function () {
    configureBackupNotifications();

    $mail = (new BackupWasSuccessfulNotification(new BackupWasSuccessful('backup', 'pcb-site')))->toMail();

    expect($mail->subject)->toBe('Successful new backup of PCB (testing)')
        ->and($mail->introLines)->toBe([
            'Great news, a new backup of PCB (testing) was successfully created on the disk named backup.',
            'Application name: PCB (testing)',
            'Backup name: pcb-site',
            'Disk: backup',
            'Newest backup size: 4 KB',
            'Number of backups: 2',
            'Total storage used: 6 KB',
            'Newest backup date: 2026/12/21 02:00:00',
            'Oldest backup date: 2026/12/20 02:00:00',
        ]);
});

it('renders success mails with their subject and summary line', function (object $notification, string $subject, string $summary) {
    configureBackupNotifications();

    $mail = $notification->toMail();

    expect($mail->subject)->toBe($subject)
        ->and($mail->level)->toBe('info')
        ->and($mail->introLines[0])->toBe($summary);
})->with([
    'successful cleanup' => fn () => [
        new CleanupWasSuccessfulNotification(new CleanupWasSuccessful('backup', 'pcb-site')),
        'Clean up of PCB (testing) backups successful',
        'The clean up of the PCB (testing) backups on the disk named backup was successful.',
    ],
    'healthy backup' => fn () => [
        new HealthyBackupWasFoundNotification(new HealthyBackupWasFound('backup', 'pcb-site')),
        'The backups for PCB (testing) on disk backup are healthy',
        'The backups for PCB (testing) are considered healthy. Good job!',
    ],
]);

it('renders failure mails as errors with the escaped exception message', function (object $notification, string $subject) {
    configureBackupNotifications();

    $mail = $notification->toMail();
    $html = (string) $mail->render();

    expect($mail->subject)->toBe($subject)
        ->and($mail->level)->toBe('error')
        ->and($mail->introLines)->toContain('Exception message: dump failed <script>alert(1)</script>');
    expect($html)
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script>alert(1)</script>');
})->with([
    'failed backup' => fn () => [
        new BackupHasFailedNotification(new BackupHasFailed(new RuntimeException('dump failed <script>alert(1)</script>'), 'backup', 'pcb-site')),
        'Failed backup of PCB (testing)',
    ],
    'failed cleanup' => fn () => [
        new CleanupHasFailedNotification(new CleanupHasFailed(new RuntimeException('dump failed <script>alert(1)</script>'), 'backup', 'pcb-site')),
        'Cleaning up the backups of PCB (testing) failed.',
    ],
]);

it('posts an unhealthy backup to the backup Discord webhook with the failed checks', function () {
    configureBackupNotifications();

    event(new UnhealthyBackupWasFound(
        diskName: 'backup',
        backupName: 'pcb-site',
        failureMessages: collect([['check' => 'MaximumAgeInDays', 'message' => 'The latest backup is too old']]),
    ));

    $embed = sentBackupEmbed();
    expect($embed['title'])->toContain('The backups for PCB (testing) are unhealthy')
        ->and($embed['title'])->toContain('The latest backup is too old')
        ->and($embed['color'])->toBe(hexdec('e32929'));
});

it('lists each failed health check in the unhealthy backup mail', function () {
    configureBackupNotifications();
    $notification = new UnhealthyBackupWasFoundNotification(new UnhealthyBackupWasFound(
        diskName: 'backup',
        backupName: 'pcb-site',
        failureMessages: collect([
            ['check' => 'MaximumAgeInDays', 'message' => 'The latest backup is too old'],
            ['check' => 'MaximumStorageInMegabytes', 'message' => 'The backups use too much storage'],
        ]),
    ));

    $mail = $notification->toMail();

    expect($mail->subject)->toBe('Important: The backups for PCB (testing) are unhealthy')
        ->and($mail->level)->toBe('error')
        ->and($mail->introLines)->toContain('- [MaximumAgeInDays] The latest backup is too old')
        ->and($mail->introLines)->toContain('- [MaximumStorageInMegabytes] The backups use too much storage');
});
