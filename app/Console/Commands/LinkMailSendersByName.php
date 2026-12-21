<?php

namespace App\Console\Commands;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\PlayerMail\Data\MailCategory;
use App\Models\MinecraftPlayer;
use App\Models\PlayerMail;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/**
 * Links mail that has no sender player to the player that has the sender's name, for example mail imported from
 * EssentialsX that only had the sender's name.
 *
 * mc-api.io gives the UUID of the player that has the name now. A player that changed their name since they sent
 * the mail is thus not found, and a name that another player took since then gives that other player.
 *
 * Each name is looked up once, with a delay between requests to stay below the mc-api.io limit of 60 requests per
 * minute.
 */
#[Signature('mail:link-senders-by-name
    {--dry-run : Look up the names, but do not change the mail}
    {--include-announcements : Also link announcements, which normally have no sender player}
    {--delay=1500 : Milliseconds to wait between requests to mc-api.io}
    {--batch=100 : Number of sender names to read from the database at a time}')]
final class LinkMailSendersByName extends Command
{
    private const LOOKUP_URL = 'https://mc-api.io/uuid/%s/java';
    private const MINECRAFT_NAME = '/^[A-Za-z0-9_]{1,16}$/';
    private const MAX_ATTEMPTS = 5;

    /**
     * @var array{names: int, linked_names: int, linked_mails: int, invalid_names: int, unknown_names: int, players_not_found: int, failed_names: int}
     */
    private array $totals = [
        'names' => 0,
        'linked_names' => 0,
        'linked_mails' => 0,
        'invalid_names' => 0,
        'unknown_names' => 0,
        'players_not_found' => 0,
        'failed_names' => 0,
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $delayMilliseconds = max(0, (int) $this->option('delay'));
        $batchSize = max(1, (int) $this->option('batch'));

        if ($dryRun) {
            $this->warn('Dry run: no mail is changed.');
        }

        $lastName = null;
        $isFirstRequest = true;
        do {
            $names = $this->nextSenderNames($lastName, $batchSize);

            foreach ($names as $name) {
                $this->totals['names']++;

                if (! preg_match(self::MINECRAFT_NAME, $name)) {
                    $this->totals['invalid_names']++;
                    $this->line("<comment>Skipped</comment> {$name}: not a Minecraft name");

                    continue;
                }

                if (! $isFirstRequest) {
                    Sleep::usleep($delayMilliseconds * 1000);
                }
                $isFirstRequest = false;

                $this->linkSender($name, $dryRun);
            }

            $lastName = $names->last();
        } while ($names->count() === $batchSize);

        $this->newLine();
        $this->table(['Result', 'Count'], collect($this->totals)->map(fn (int $count, string $result): array => [$result, $count])->values()->all());

        return self::SUCCESS;
    }

    /**
     * The next sender names after the given name, in name order. Names are compared without case, so each name is
     * looked up once.
     *
     * @return Collection<int, string>
     */
    private function nextSenderNames(?string $afterName, int $batchSize): Collection
    {
        return $this->mailWithoutSender()
            ->when($afterName !== null, fn (Builder $query) => $query->where('sender_name', '>', $afterName))
            ->distinct()
            ->orderBy('sender_name')
            ->limit($batchSize)
            ->pluck('sender_name');
    }

    /**
     * @return Builder<PlayerMail>
     */
    private function mailWithoutSender(): Builder
    {
        return PlayerMail::query()
            ->whereNull('sender_player_id')
            ->when(! $this->option('include-announcements'), fn (Builder $query) => $query->where('category', MailCategory::DIRECT));
    }

    private function linkSender(string $name, bool $dryRun): void
    {
        $uuid = $this->lookUpUuid($name);
        if ($uuid === false) {
            $this->totals['failed_names']++;

            return;
        }
        if ($uuid === null) {
            $this->totals['unknown_names']++;
            $this->line("<comment>Not found</comment> {$name}: no Minecraft account has this name now");

            return;
        }

        $player = MinecraftPlayer::whereUuid($uuid)->first();
        if ($player === null) {
            $this->totals['players_not_found']++;
            $this->line("<comment>Not found</comment> {$name}: UUID {$uuid->trimmed()} is not in the players table");

            return;
        }

        $mail = $this->mailWithoutSender()->where('sender_name', $name);
        $mailCount = $dryRun ? $mail->count() : $mail->update(['sender_player_id' => $player->id]);

        $this->totals['linked_names']++;
        $this->totals['linked_mails'] += $mailCount;
        $this->line(($dryRun ? '<info>Would link</info>' : '<info>Linked</info>')." {$name}: {$mailCount} mail to player {$player->id}");
    }

    /**
     * @return MinecraftUUID|null|false The UUID, null if no account has the name, or false if the lookup failed
     */
    private function lookUpUuid(string $name): MinecraftUUID|null|false
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                $response = Http::acceptJson()
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->get(sprintf(self::LOOKUP_URL, rawurlencode($name)));
            } catch (ConnectionException $e) {
                $this->warn("Request for {$name} failed: {$e->getMessage()}");
                Sleep::sleep(2 ** $attempt);

                continue;
            }

            if ($response->successful()) {
                $uuid = MinecraftUUID::tryParse((string) $response->json('uuid'));
                if ($uuid === null) {
                    $this->error("Unexpected response for {$name}: {$response->body()}");

                    return false;
                }

                return $uuid;
            }

            // mc-api.io answers 400 for a name that no Java account can have
            if ($response->status() === 404 || $response->status() === 400) {
                return null;
            }

            // Over the rate limit, or a server error: wait as mc-api.io asks, then try again
            $waitSeconds = (int) ($response->header('Retry-After') ?: 2 ** $attempt);
            $this->warn("mc-api.io answered {$response->status()} for {$name}. Waiting {$waitSeconds}s.");
            Sleep::sleep($waitSeconds);
        }

        $this->error("Gave up on {$name} after ".self::MAX_ATTEMPTS.' attempts');

        return false;
    }
}
