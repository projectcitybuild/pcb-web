<?php

namespace App\Domains\BanAppeals\UseCases;

use App\Core\Data\Exceptions\NotImplementedException;
use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Domains\BanAppeals\Data\BanAppealStatus;
use App\Domains\BanAppeals\Exceptions\AppealAlreadyDecidedException;
use App\Domains\BanAppeals\Exceptions\NoPlayerForActionException;
use App\Domains\Bans\Data\UnbanType;
use App\Domains\Bans\Exceptions\BanNotFoundException;
use App\Models\Account;
use App\Models\BanAppeal;
use App\Models\MinecraftPlayer;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class UpdateBanAppeal
{
    public function __construct(
        private AuditEventRecorder $auditEventRecorder,
    ) {}

    /**
     * @param  BanAppeal  $banAppeal  The ban appeal to update
     * @param  Account  $decidingAccount  The account of the deciding staff
     * @param  string  $decisionNote  The message to be shown to the appealing player
     * @param  BanAppealStatus  $status  The new status of the appeal
     *
     * @throws AppealAlreadyDecidedException if the appeal has already been decided
     * @throws NoPlayerForActionException if the banning account has no minecraft players to perform the action
     * @throws NotImplementedException if an unimplemented ban decision is used
     * @throws BanNotFoundException if an unban is accepted but the appeal has no ban that is still in force
     */
    public function execute(
        BanAppeal $banAppeal,
        Account $decidingAccount,
        string $decisionNote,
        BanAppealStatus $status,
    ): void {
        if ($banAppeal->status != BanAppealStatus::PENDING) {
            throw new AppealAlreadyDecidedException;
        }

        if ($status == BanAppealStatus::ACCEPTED_TEMPBAN) {
            // TODO: create unban with tempban implementation when tempbans are sorted
            throw new NotImplementedException;
        }

        if ($decidingAccount->minecraftAccount()->doesntExist()) {
            throw new NoPlayerForActionException;
        }

        $decidingPlayer = $decidingAccount->minecraftAccount->first();

        // An appeal can be made without choosing a ban, and the ban may already have been lifted. Either way there is
        // nothing to unban, so the appeal is left undecided.
        $ban = $banAppeal->gamePlayerBan;
        if ($status == BanAppealStatus::ACCEPTED_UNBAN && ($ban === null || ! $ban->isActive())) {
            throw new BanNotFoundException;
        }

        DB::transaction(function () use ($banAppeal, $decidingPlayer, $decisionNote, $status, $ban): void {
            $banAppeal->decision_note = $decisionNote;
            $banAppeal->decider_player_minecraft_id = $decidingPlayer->id;
            $banAppeal->status = $status;
            $banAppeal->decided_at = now();
            $oldStatus = $banAppeal->getOriginal('status');
            $banAppeal->save();

            $this->auditEventRecorder->record(
                subject: $banAppeal,
                event: strtolower($status->humanReadable()),
                oldValues: ['status' => $oldStatus instanceof BanAppealStatus ? $oldStatus->value : $oldStatus],
                newValues: ['status' => $status->value],
            );

            if ($status == BanAppealStatus::ACCEPTED_UNBAN) {
                $unbannerUuid = new MinecraftUUID($decidingPlayer->uuid);
                $unbannerPlayer = MinecraftPlayer::whereUuid($unbannerUuid)->first()
                    ?? throw new ModelNotFoundException('Unbanner player not found');

                $ban->update([
                    'unbanned_at' => now(),
                    'unbanner_player_id' => $unbannerPlayer->id,
                    'unban_type' => UnbanType::APPEALED->value,
                ]);
            }
        });
    }
}
