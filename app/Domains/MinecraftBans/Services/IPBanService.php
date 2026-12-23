<?php

namespace App\Domains\MinecraftBans\Services;

use App\Domains\MinecraftBans\Data\CreateIPBan;
use App\Domains\MinecraftBans\Data\DeleteIPBan;
use App\Domains\MinecraftBans\Data\UpdateIPBan;
use App\Domains\MinecraftBans\Exceptions\AlreadyBannedException;
use App\Domains\MinecraftBans\Exceptions\BanNotFoundException;
use App\Domains\MinecraftEventBus\Events\IpAddressBanned;
use App\Models\GameIPBan;
use App\Models\MinecraftPlayer;

class IPBanService
{
    public function find(string $ip): ?GameIPBan
    {
        return GameIPBan::where('ip_address', $ip)
            ->whereNull('unbanned_at')
            ->first();
    }

    public function create(CreateIPBan $req): GameIPBan
    {
        throw_if(
            $this->find($req->ip) !== null,
            new AlreadyBannedException('IP address already banned ('.$req->ip.')'),
        );

        $bannerPlayer = MinecraftPlayer::firstOrCreate(
            uuid: $req->bannerUuid,
            alias: $req->bannerAlias,
        );

        $ban = GameIPBan::create([
            'ip_address' => $req->ip,
            'reason' => $req->reason,
            'banner_player_id' => $bannerPlayer->id,
            'created_at' => $req->createdAt ?? now(),
        ]);

        IpAddressBanned::dispatch($ban);

        return $ban;
    }

    /**
     * @throws AlreadyBannedException if the ban is active and another active ban has the same IP address
     */
    public function update(UpdateIPBan $req): GameIPBan
    {
        $ban = GameIPBan::findOrFail($req->id);

        throw_if(
            $ban->unbanned_at === null
                && GameIPBan::where('ip_address', $req->ip)
                    ->whereNull('unbanned_at')
                    ->whereKeyNot($ban->id)
                    ->exists(),
            new AlreadyBannedException('IP address already banned ('.$req->ip.')'),
        );

        $bannerPlayer = MinecraftPlayer::firstOrCreate(
            uuid: $req->bannerUuid,
            alias: $req->bannerAlias,
        );

        $ban->update([
            'ip_address' => $req->ip,
            'reason' => $req->reason,
            'banner_player_id' => $bannerPlayer->id,
            'created_at' => $req->createdAt,
        ]);

        return $ban;
    }

    public function delete(DeleteIPBan $req): GameIPBan
    {
        $existingBan = GameIPBan::where('ip_address', $req->ip)
            ->whereNull('unbanned_at')
            ->first()
            ?? throw new BanNotFoundException;

        $unbannerPlayer = MinecraftPlayer::firstOrCreate(uuid: $req->unbannerUuid);

        $existingBan->update([
            'unbanned_at' => now(),
            'unbanner_player_id' => $unbannerPlayer->id,
            'unban_type' => $req->unbanType->value,
        ]);

        return $existingBan->refresh();
    }
}
