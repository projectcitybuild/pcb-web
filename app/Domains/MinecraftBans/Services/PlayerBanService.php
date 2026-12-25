<?php

namespace App\Domains\MinecraftBans\Services;

use App\Core\Data\Exceptions\ConflictException;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\MinecraftBans\Data\CreatePlayerBan;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Domains\MinecraftBans\Data\UpdatePlayerBan;
use App\Domains\MinecraftBans\Exceptions\AlreadyBannedException;
use App\Domains\MinecraftBans\Exceptions\BanNotFoundException;
use App\Domains\MinecraftEventBus\Events\MinecraftUuidBanned;
use App\Models\GamePlayerBan;
use App\Models\MinecraftPlayer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PlayerBanService
{
    public function __construct(
        private readonly ServerBanStateService $serverBanStateService,
    ) {}

    public function store(CreatePlayerBan $req): GamePlayerBan
    {
        return $this->serverBanStateService->applyAdminMutation(
            [$req->bannedUuid->full()],
            fn (): GamePlayerBan => $this->create($req),
        );
    }

    public function storeFromServerEvent(CreatePlayerBan $req): GamePlayerBan
    {
        return $this->create($req);
    }

    private function create(CreatePlayerBan $req): GamePlayerBan
    {
        return DB::transaction(function () use ($req): GamePlayerBan {
            $bannedPlayer = MinecraftPlayer::firstOrCreate($req->bannedUuid, alias: $req->bannedAlias);

            throw_if(
                GamePlayerBan::whereBannedPlayer($bannedPlayer)
                    ->active()
                    ->exists(),
                new AlreadyBannedException('UUID already banned ('.$req->bannedUuid.')'),
            );

            $bannerPlayer = optional(
                $req->bannerUuid,
                fn ($uuid) => MinecraftPlayer::firstOrCreate($uuid, alias: $req->bannerAlias),
            );
            $unbannerPlayer = optional(
                $req->unbannerUuid,
                fn ($uuid) => MinecraftPlayer::firstOrCreate($uuid, alias: $req->unbannerAlias),
            );

            $ban = GamePlayerBan::create([
                'banned_player_id' => $bannedPlayer->id,
                'banned_alias_at_time' => $req->bannedAlias,
                'banner_player_id' => $bannerPlayer?->id,
                'reason' => $req->reason,
                'additional_info' => $req->additionalInfo,
                'expires_at' => $req->expiresAt,
                'created_at' => $req->createdAt,
                'unbanned_at' => $req->unbannedAt,
                'unbanner_player_id' => $unbannerPlayer?->id,
                'unban_type' => $req->unbanType,
            ]);
            $ban->load('bannedPlayer', 'bannerPlayer', 'unbannerPlayer');

            Log::info('Created UUID ban', ['ban' => $ban]);

            $this->notifyServers($ban);

            return $ban;
        });
    }

    public function update(UpdatePlayerBan $req): GamePlayerBan
    {
        $existingBan = GamePlayerBan::with('bannedPlayer')->findOrFail($req->id);
        $existingUuid = $this->fullUuid($existingBan->bannedPlayer->uuid);
        $updatedUuid = strtolower($req->bannedUuid->full());

        $operation = function () use ($req, $existingUuid): GamePlayerBan {
            return DB::transaction(function () use ($req, $existingUuid): GamePlayerBan {
                $ban = GamePlayerBan::query()
                    ->whereKey($req->id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $ban->load('bannedPlayer');

                if ($this->fullUuid($ban->bannedPlayer->uuid) !== $existingUuid) {
                    throw new ConflictException('The ban changed while it was being updated. Please retry.');
                }

                $bannedPlayer = MinecraftPlayer::firstOrCreate($req->bannedUuid, alias: $req->bannedAlias);

                $bannerPlayer = optional(
                    $req->bannerUuid,
                    fn ($uuid) => MinecraftPlayer::firstOrCreate($uuid, alias: $req->bannerAlias),
                );
                $unbannerPlayer = optional(
                    $req->unbannerUuid,
                    fn ($uuid) => MinecraftPlayer::firstOrCreate($uuid, alias: $req->unbannerAlias),
                );

                $prevBan = $ban;

                $ban->fill([
                    'banned_player_id' => $bannedPlayer->id,
                    'banned_alias_at_time' => $req->bannedAlias,
                    'banner_player_id' => $bannerPlayer?->id,
                    'reason' => $req->reason,
                    'additional_info' => $req->additionalInfo,
                    'expires_at' => $req->expiresAt,
                    'created_at' => $req->createdAt,
                    'updated_at' => now(),
                    'unbanned_at' => $req->unbannedAt,
                    'unbanner_player_id' => $unbannerPlayer?->id,
                    'unban_type' => $req->unbanType?->value,
                ]);
                $ban->save();
                $ban->load('bannedPlayer', 'bannerPlayer', 'unbannerPlayer');

                Log::info('Updated UUID ban', ['current_ban' => $prevBan, 'updated_ban' => $ban]);

                $this->notifyServers($ban);

                return $ban;
            });
        };

        return $this->serverBanStateService->applyAdminMutation(
            [$existingUuid, $updatedUuid],
            $operation,
        );
    }

    public function unbanByUuid(
        MinecraftUUID $bannedUuid,
        string $bannedAlias,
        ?MinecraftUUID $unbannerUuid,
        ?string $unbannerAlias,
        Carbon $unbannedAt,
    ): ?GamePlayerBan {
        return DB::transaction(function () use (
            $bannedUuid,
            $bannedAlias,
            $unbannerUuid,
            $unbannerAlias,
            $unbannedAt,
        ): ?GamePlayerBan {
            $bannedPlayer = MinecraftPlayer::firstOrCreate($bannedUuid, alias: $bannedAlias);
            $ban = GamePlayerBan::whereBannedPlayer($bannedPlayer)
                ->active()
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($ban === null) {
                return null;
            }

            $unbannerPlayer = optional(
                $unbannerUuid,
                fn ($uuid) => MinecraftPlayer::firstOrCreate($uuid, alias: $unbannerAlias),
            );
            $ban->fill([
                'unbanned_at' => $unbannedAt,
                'unbanner_player_id' => $unbannerPlayer?->id,
                'unban_type' => UnbanType::MANUAL->value,
                'updated_at' => now(),
            ]);
            $ban->save();
            $ban->load('bannedPlayer', 'bannerPlayer', 'unbannerPlayer');

            Log::info('Unbanned UUID', ['ban' => $ban]);

            return $ban;
        });
    }

    /**
     * Ends a ban because its appeal was accepted.
     *
     * @throws BanNotFoundException if the ban has already ended
     */
    public function liftForAppeal(GamePlayerBan $ban, MinecraftPlayer $unbanner): void
    {
        $this->serverBanStateService->applyAdminMutation(
            [$this->fullUuid($ban->bannedPlayer->uuid)],
            function () use ($ban, $unbanner): void {
                $lockedBan = GamePlayerBan::lockForUpdate()->findOrFail($ban->id);
                throw_unless($lockedBan->isActive(), new BanNotFoundException);

                $lockedBan->update([
                    'unbanned_at' => now(),
                    'unbanner_player_id' => $unbanner->id,
                    'unban_type' => UnbanType::APPEALED->value,
                ]);
            },
        );
    }

    /**
     * Ends a ban that has reached its expiry time. Does nothing if the ban has since ended or been extended.
     */
    public function expire(GamePlayerBan $ban): void
    {
        $this->serverBanStateService->applyAdminMutation(
            [$this->fullUuid($ban->bannedPlayer->uuid)],
            function () use ($ban): void {
                GamePlayerBan::whereKey($ban->id)
                    ->whereNull('unbanned_at')
                    ->where('expires_at', '<=', now())
                    ->lockForUpdate()
                    ->first()
                    ?->update([
                        'unbanned_at' => now(),
                        'unban_type' => UnbanType::EXPIRED->value,
                    ]);
            },
        );
    }

    /**
     * Deletes a ban. Its appeals are kept, as if they had been made without choosing a ban.
     */
    public function delete(int $id): void
    {
        $existingBan = GamePlayerBan::with('bannedPlayer')->findOrFail($id);
        $existingUuid = $this->fullUuid($existingBan->bannedPlayer->uuid);

        $operation = function () use ($id, $existingUuid): void {
            DB::transaction(function () use ($id, $existingUuid): void {
                $ban = GamePlayerBan::query()
                    ->whereKey($id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $ban->load('bannedPlayer');

                if ($this->fullUuid($ban->bannedPlayer->uuid) !== $existingUuid) {
                    throw new ConflictException('The ban changed while it was being deleted. Please retry.');
                }

                $ban->banAppeals()->update(['game_ban_id' => null]);
                $ban->delete();
                Log::info('Deleted UUID ban', ['ban' => $ban]);
            });
        };

        $this->serverBanStateService->applyAdminMutation([$existingUuid], $operation);
    }

    public function allForUuid(MinecraftUUID $playerUuid, bool $onlyActive): Collection
    {
        $player = MinecraftPlayer::whereUuid($playerUuid)->first();
        if ($player === null) {
            return collect();
        }
        return GamePlayerBan::whereBannedPlayer($player)
            ->when($onlyActive, fn ($q) => $q->active())
            ->get();
    }

    public function firstActive(MinecraftPlayer $player): ?GamePlayerBan
    {
        return GamePlayerBan::whereBannedPlayer($player)
            ->active()
            ->first();
    }

    private function fullUuid(string|MinecraftUUID $uuid): string
    {
        $uuid = $uuid instanceof MinecraftUUID ? $uuid : new MinecraftUUID($uuid);

        return strtolower($uuid->full());
    }

    /**
     * Servers kick the player when they receive a ban, so a ban that has ended must not be sent.
     */
    private function notifyServers(GamePlayerBan $ban): void
    {
        if ($ban->isActive()) {
            MinecraftUuidBanned::dispatch($ban);
        }
    }
}
