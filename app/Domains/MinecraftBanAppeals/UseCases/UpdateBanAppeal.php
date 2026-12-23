<?php

namespace App\Domains\MinecraftBanAppeals\UseCases;

use App\Core\Data\Exceptions\NotImplementedException;
use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Domains\MinecraftBanAppeals\Data\BanAppealStatus;
use App\Domains\MinecraftBanAppeals\Exceptions\AppealAlreadyDecidedException;
use App\Domains\MinecraftBanAppeals\Exceptions\NoPlayerForActionException;
use App\Domains\MinecraftBans\Exceptions\BanNotFoundException;
use App\Domains\MinecraftBans\Services\PlayerBanService;
use App\Models\Account;
use App\Models\BanAppeal;
use Illuminate\Support\Facades\DB;

class UpdateBanAppeal
{
    public function __construct(
        private AuditEventRecorder $auditEventRecorder,
        private PlayerBanService $playerBanService,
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
        $this->requirePending($banAppeal);

        if ($status == BanAppealStatus::ACCEPTED_TEMPBAN) {
            // TODO: create unban with tempban implementation when tempbans are sorted
            throw new NotImplementedException;
        }

        if ($decidingAccount->minecraftAccount()->doesntExist()) {
            throw new NoPlayerForActionException;
        }

        $decidingPlayer = $decidingAccount->minecraftAccount->first();

        // The appeal is locked while it is checked and decided, so two reviewers deciding at once cannot both succeed.
        DB::transaction(function () use ($banAppeal, $decidingPlayer, $decisionNote, $status): void {
            $lockedAppeal = BanAppeal::lockForUpdate()->findOrFail($banAppeal->id);
            $this->requirePending($lockedAppeal);

            if ($status == BanAppealStatus::ACCEPTED_UNBAN) {
                // An appeal can be made without choosing a ban, and the ban may already have been lifted. Either way
                // there is nothing to unban, so the appeal is left undecided.
                $ban = $lockedAppeal->gamePlayerBan ?? throw new BanNotFoundException;
                $this->playerBanService->liftForAppeal($ban, unbanner: $decidingPlayer);
            }

            $oldStatus = $lockedAppeal->status;
            $lockedAppeal->decision_note = $decisionNote;
            $lockedAppeal->decider_player_minecraft_id = $decidingPlayer->id;
            $lockedAppeal->status = $status;
            $lockedAppeal->decided_at = now();
            $lockedAppeal->save();

            $this->auditEventRecorder->record(
                subject: $lockedAppeal,
                event: strtolower($status->humanReadable()),
                oldValues: ['status' => $oldStatus->value],
                newValues: ['status' => $status->value],
            );
        });

        $banAppeal->refresh();
    }

    private function requirePending(BanAppeal $banAppeal): void
    {
        if ($banAppeal->status != BanAppealStatus::PENDING) {
            throw new AppealAlreadyDecidedException;
        }
    }
}
