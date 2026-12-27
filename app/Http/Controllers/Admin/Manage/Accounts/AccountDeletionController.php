<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Core\Domains\Auditing\AuditEventRecorder;
use App\Domains\AccountDeletion\Exceptions\DeletionNotCancellableException;
use App\Domains\AccountDeletion\UseCases\CancelAccountDeletion;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountDeletionArchivePageData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

final class AccountDeletionController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;

    /**
     * Cancels a deletion that has not been scrubbed yet.
     */
    public function destroy(Request $request, Account $account, CancelAccountDeletion $cancelAccountDeletion): RedirectResponse
    {
        $this->requires(WebManagePermission::ACCOUNTS_DELETE);

        abort_if($account->isAdmin() && ! $request->user()->isAdmin(), 403);
        abort_if($account->deletion === null, 404);

        try {
            $cancelAccountDeletion->execute($account->deletion);
        } catch (DeletionNotCancellableException $exception) {
            return back()->withErrors(['error' => $exception->getMessage()]);
        }

        return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account)
            ->with(['success' => 'Deletion cancelled']);
    }

    public function show(Account $account, AuditEventRecorder $auditEventRecorder): Response
    {
        $this->requires(WebManagePermission::ACCOUNTS_VIEW_ARCHIVE);

        $archive = $account->deletion?->archive;
        abort_if($archive === null, 404);

        $auditEventRecorder->record(subject: $account, event: 'deletion-archive-viewed');

        return $this->inertiaRender('Accounts/AccountDeletionArchive', new AdminAccountDeletionArchivePageData(
            account_id: $account->id,
            archive: $archive,
        ));
    }
}
