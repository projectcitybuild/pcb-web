<?php

namespace App\Http\Controllers\Admin\Manage\Servers;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Servers\AdminServerTokenCreatePageData;
use App\Http\Data\Admin\Manage\Servers\AdminServerTokenData;
use App\Http\Data\Admin\Manage\Servers\AdminServerTokenEditPageData;
use App\Http\Data\Admin\Manage\Servers\AdminServerTokenListPageData;
use App\Http\Requests\Admin\Manage\ServerTokenRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Server;
use App\Models\ServerToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class ServerTokenController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use SortsAdminLists;

    private const REVEALED_TOKEN_SESSION_KEY = 'revealed_server_token';

    public function index(Request $request): Response
    {
        $this->requires(WebManagePermission::SERVER_TOKENS_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'description' => 'description',
            'created_at' => 'created_at',
            'updated_at' => 'updated_at',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $query = ServerToken::query()->with('server:id,name');
        $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');
        $tokens = $query->get()
            ->map(fn (ServerToken $serverToken): AdminServerTokenData => AdminServerTokenData::fromModel($serverToken));

        return $this->inertiaRender('ServerTokens/ServerTokenList', new AdminServerTokenListPageData(
            ...$sortState,
            tokens: $tokens->all(),
            // Only present on the request immediately after creation; see store()
            revealed_token: $request->session()->get(self::REVEALED_TOKEN_SESSION_KEY),
        ));
    }

    public function create(Request $request): Response
    {
        $this->requires(WebManagePermission::SERVER_TOKENS_EDIT);

        return $this->inertiaRender('ServerTokens/ServerTokenCreate', new AdminServerTokenCreatePageData(
            servers: $this->serverOptions(),
        ));
    }

    public function store(ServerTokenRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $validated = $this->joinAllowedIps($validated);

        ServerToken::create($validated);

        // The plaintext token is only shown once, so it's flashed to the next page rather than stored in the list
        return to_route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX)
            ->with([
                'success' => 'Server token created successfully.',
                self::REVEALED_TOKEN_SESSION_KEY => $validated['token'],
            ]);
    }

    public function edit(ServerToken $serverToken): Response
    {
        $this->requires(WebManagePermission::SERVER_TOKENS_EDIT);

        return $this->inertiaRender('ServerTokens/ServerTokenEdit', new AdminServerTokenEditPageData(
            token: AdminServerTokenData::fromModel($serverToken),
            servers: $this->serverOptions(),
        ));
    }

    public function update(ServerTokenRequest $request, ServerToken $serverToken): RedirectResponse
    {
        $validated = $request->validated();

        $validated = $this->joinAllowedIps($validated);

        $serverToken->update($validated);

        return to_route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX)
            ->with(['success' => 'Server token updated successfully.']);
    }

    public function destroy(Request $request, ServerToken $serverToken): RedirectResponse
    {
        $this->requires(WebManagePermission::SERVER_TOKENS_EDIT);

        $serverToken->delete();

        return to_route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX)
            ->with(['success' => 'Server token deleted successfully.']);
    }

    /**
     * Turns the one-IP-per-line form value into the comma separated list the token stores. Browsers send textarea
     * lines separated by CRLF, so any line break is accepted.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function joinAllowedIps(array $validated): array
    {
        if (! isset($validated['allowed_ips'])) {
            return $validated;
        }

        $validated['allowed_ips'] = collect(preg_split('/\R/', $validated['allowed_ips']))
            ->map(fn (string $ip): string => trim($ip))
            ->filter(fn (string $ip): bool => $ip !== '')
            ->join(',') ?: null;

        return $validated;
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function serverOptions(): array
    {
        return Server::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Server $server): array => ['id' => $server->id, 'name' => $server->name])
            ->all();
    }
}
