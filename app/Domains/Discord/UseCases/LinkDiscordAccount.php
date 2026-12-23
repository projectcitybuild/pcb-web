<?php

namespace App\Domains\Discord\UseCases;

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Core\Domains\Discord\DiscordRoleSyncDispatcher;
use App\Domains\Discord\Data\DiscordIdentity;
use App\Domains\Discord\Exceptions\DiscordAccountAlreadyLinkedException;
use App\Models\Account;
use App\Models\ExternalAccount;
use Illuminate\Support\Facades\DB;

final class LinkDiscordAccount
{
    public function __construct(
        private AuditEventRecorder $auditEventRecorder,
        private DiscordRoleSyncDispatcher $dispatcher,
    ) {}

    /**
     * Links the Discord user to the account. If they are already linked, it updates the username.
     *
     * @throws DiscordAccountAlreadyLinkedException
     */
    public function execute(Account $account, DiscordIdentity $identity): void
    {
        DB::transaction(function () use ($account, $identity): void {
            Account::whereKey($account->getKey())->lockForUpdate()->firstOrFail();

            $identityLink = ExternalAccount::query()
                ->where('provider', ExternalAccount::PROVIDER_DISCORD)
                ->where('provider_user_id', $identity->userId)
                ->lockForUpdate()
                ->first();

            if ($identityLink !== null && (int) $identityLink->account_id !== (int) $account->getKey()) {
                throw new DiscordAccountAlreadyLinkedException;
            }

            $accountLink = $account->externalAccounts()
                ->where('provider', ExternalAccount::PROVIDER_DISCORD)
                ->lockForUpdate()
                ->first();

            if ($accountLink === null) {
                $this->connect($account, $identity);
                return;
            }
            if ($accountLink->provider_user_id !== $identity->userId) {
                throw new DiscordAccountAlreadyLinkedException;
            }
            $this->reverify($account, $accountLink, $identity);
        });

        $this->dispatcher->dispatchForDiscordUserId($identity->userId, 'linked');
    }

    private function connect(Account $account, DiscordIdentity $identity): void
    {
        ExternalAccount::create([
            'account_id' => $account->getKey(),
            'provider' => ExternalAccount::PROVIDER_DISCORD,
            'provider_user_id' => $identity->userId,
            'username' => $identity->username,
            'verified_at' => now(),
        ]);

        $this->auditEventRecorder->record(
            subject: $account,
            event: 'connected Discord account',
            newValues: [
                'discord_user_id' => $identity->userId,
                'discord_username' => $identity->username,
            ],
        );
    }

    private function reverify(Account $account, ExternalAccount $link, DiscordIdentity $identity): void
    {
        $oldUsername = $link->username;
        $link->update([
            'username' => $identity->username,
            'verified_at' => now(),
        ]);

        $this->auditEventRecorder->record(
            subject: $account,
            event: 'reverified Discord account',
            oldValues: ['discord_username' => $oldUsername],
            newValues: ['discord_username' => $identity->username],
        );
    }
}
