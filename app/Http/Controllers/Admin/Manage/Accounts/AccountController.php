<?php

namespace App\Http\Controllers\Admin\Manage\Accounts;

use App\Domains\AccountDeletion\UseCases\RequestAccountDeletion;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Registration\UseCases\CreateUnactivatedAccount;
use App\Http\Controllers\Admin\RendersAdminLists;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountData;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountDeletionData;
use App\Http\Data\Admin\Manage\Accounts\AdminAccountPageData;
use App\Http\Filters\EqualFilter;
use App\Http\Filters\LikeFilter;
use App\Http\Requests\Admin\Manage\AccountRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Account;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Pipeline;
use Inertia\Response;
use Stripe\Exception\ApiErrorException;

class AccountController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminLists;
    use SortsAdminLists;

    public function index(Request $request): Response|LengthAwarePaginator
    {
        $this->requires(WebManagePermission::ACCOUNTS_VIEW);

        $canViewEmail = $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL);

        $sortableColumns = [
            'id' => 'id',
            'username' => 'username',
            'activated' => 'activated',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];
        if ($canViewEmail) {
            $sortableColumns['email'] = 'email';
        }
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $accounts = function () use ($request, $canViewEmail, $sortableColumns, $sortState) {
            $hasPlayer = $request->query->get('has_player');
            $query = Account::query();

            if ($hasPlayer === '1') {
                $query->has('minecraftAccount');
            } elseif ($hasPlayer === '0') {
                $query->doesntHave('minecraftAccount');
            }

            $pipes = [
                new LikeFilter('username', $request->query->get('username')),
                // Otherwise a hidden email could be guessed one letter at a time
                new LikeFilter('email', $canViewEmail ? $request->query->get('email') : null),
                new EqualFilter('activated', $request->query->get('activated')),
            ];
            $query = Pipeline::send($query)
                ->through($pipes)
                ->thenReturn()
                ->with('minecraftAccount');

            $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');

            return $query->paginate(50);
        };

        return $this->adminList(
            $request,
            component: 'Accounts/AccountList',
            prop: 'accounts',
            paginate: $accounts,
            toData: fn (Account $account): AdminAccountData => AdminAccountData::fromModel($account, $canViewEmail),
            props: $sortState,
        );
    }

    public function show(Account $account): Response
    {
        $this->requires(WebManagePermission::ACCOUNTS_VIEW);

        $account->load([
            'roles',
            'badges',
            'minecraftAccount',
            'discordAccount',
            'activations',
            'donations',
        ]);

        if ($this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL)) {
            $account->load('emailChangeRequests');
        }

        if ($this->can(WebManagePermission::TROPHIES_VIEW)) {
            $account->load(['trophies.event', 'trophies.account']);
        }

        if ($this->can(WebManagePermission::MILESTONES_VIEW)) {
            $account->load(['milestones' => fn (Relation $query) => $query->with('milestone')->orderByDesc('reached_at')]);
        }

        return $this->inertiaRender('Accounts/AccountShow', new AdminAccountPageData(
            account: AdminAccountData::fromModel(
                $account,
                $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL),
            ),
            deletion: $this->can(WebManagePermission::ACCOUNTS_DELETE) ? AdminAccountDeletionData::forAccount($account) : null,
        ));
    }

    public function create(): Response
    {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);

        return $this->inertiaRender('Accounts/AccountCreate');
    }

    public function store(AccountRequest $request, CreateUnactivatedAccount $createUnactivatedAccount): RedirectResponse
    {
        $validated = $request->validated();

        $account = $createUnactivatedAccount->execute(
            email: $validated['email'],
            username: $validated['username'],
            password: $validated['password'],
            sendActivationEmail: false,
        );
        $account->created_at = $validated['created_at'];
        $account->save();

        return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account)
            ->with(['success' => 'Account created successfully.']);
    }

    public function edit(Account $account): Response
    {
        $this->requires(WebManagePermission::ACCOUNTS_EDIT);

        return $this->inertiaRender('Accounts/AccountEdit', new AdminAccountPageData(
            account: AdminAccountData::fromModel($account, $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL)),
        ));
    }

    public function destroy(Request $request, Account $account, RequestAccountDeletion $requestAccountDeletion): RedirectResponse
    {
        $this->requires(WebManagePermission::ACCOUNTS_DELETE);

        // Only administrators may delete an administrator.
        abort_if($account->isAdmin() && ! $request->user()->isAdmin(), 403);
        // Deleting yourself goes through your account settings, which confirms your password.
        abort_if($account->is($request->user()), 403);

        $scrubImmediately = $request->validate(['scrub_immediately' => ['sometimes', 'boolean']])['scrub_immediately'] ?? false;

        try {
            $requestAccountDeletion->execute($account, staff: $request->user(), scrubImmediately: (bool) $scrubImmediately);
        } catch (ApiErrorException $exception) {
            report($exception);

            return back()->withErrors([
                'error' => 'Billing could not be cancelled, so the account was not deleted. Please try again later.',
            ]);
        }

        return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account)
            ->with(['success' => $account->refresh()->deletion?->scrubbed_at !== null
                ? 'Account deleted and scrubbed'
                : 'Account locked. It will be scrubbed after the grace period.']);
    }

    public function update(AccountRequest $request, Account $account): RedirectResponse
    {
        // Only administrators may change an administrator's credentials, so a non-admin cannot take over their account.
        abort_if($account->isAdmin() && ! $request->user()->isAdmin(), 403);

        $validated = $request->validated();

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        // Left blank by staff who cannot see the current email
        if (blank($validated['email'] ?? null)) {
            unset($validated['email']);
        }

        $createdAt = $validated['created_at'];
        unset($validated['created_at']);

        $account->fill($validated);
        $account->created_at = $createdAt;
        $account->save();

        return to_route(RoutesWebAdmin::MANAGE_ACCOUNTS_SHOW, $account)
            ->with(['success' => 'Account updated successfully.']);
    }
}
