<?php

namespace App\Http\Controllers\Admin\Manage\Servers;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminServerTokenData;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Server;
use App\Models\ServerToken;
use Illuminate\Http\Request;

class ServerTokenController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use SortsAdminLists;

    private const REVEALED_TOKEN_SESSION_KEY = 'revealed_server_token';

    public function index(Request $request)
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
            ->map(fn (ServerToken $serverToken): array => AdminServerTokenData::fromModel($serverToken)->toArray());

        return $this->inertiaRender('ServerTokens/ServerTokensList', [
            'tokens' => $tokens,
            // Only present on the request immediately after creation; see store()
            'revealed_token' => $request->session()->get(self::REVEALED_TOKEN_SESSION_KEY),
        ] + $sortState);
    }

    public function create(Request $request)
    {
        $this->requires(WebManagePermission::SERVER_TOKENS_EDIT);

        return $this->inertiaRender('ServerTokens/ServerTokenCreate', [
            'servers' => $this->serverOptions(),
        ]);
    }

    public function store(Request $request)
    {
        $this->requires(WebManagePermission::SERVER_TOKENS_EDIT);

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'description' => ['required', 'string'],
            'allowed_ips' => 'nullable',
            'server_id' => ['required', 'integer', 'exists:servers,id'],
        ]);

        $allowedIps = $validated['allowed_ips'] ?? '';
        if (! empty($allowedIps)) {
            $validated['allowed_ips'] = collect(explode(PHP_EOL, $allowedIps))
                ->filter(fn ($ip) => ! empty($ip))
                ->join(',');
        }

        ServerToken::create($validated);

        // The plaintext token is only shown once, so it's flashed to the next page rather than stored in the list
        return to_route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX)
            ->with([
                'success' => 'Server token created successfully.',
                self::REVEALED_TOKEN_SESSION_KEY => $validated['token'],
            ]);
    }

    public function edit(ServerToken $serverToken)
    {
        $this->requires(WebManagePermission::SERVER_TOKENS_EDIT);

        return $this->inertiaRender('ServerTokens/ServerTokenEdit', [
            'token' => AdminServerTokenData::fromModel($serverToken),
            'servers' => $this->serverOptions(),
        ]);
    }

    public function update(Request $request, ServerToken $serverToken)
    {
        $this->requires(WebManagePermission::SERVER_TOKENS_EDIT);

        $validated = $request->validate([
            'description' => ['required', 'string'],
            'allowed_ips' => 'nullable',
            'server_id' => ['required', 'integer', 'exists:servers,id'],
        ]);

        $allowedIps = $validated['allowed_ips'];
        if (! empty($allowedIps)) {
            $validated['allowed_ips'] = collect(explode(PHP_EOL, $allowedIps))
                ->filter(fn ($ip) => ! empty($ip))
                ->join(',');
        }

        $serverToken->update($validated);

        return to_route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX)
            ->with(['success' => 'Server token updated successfully.']);
    }

    public function destroy(Request $request, ServerToken $serverToken)
    {
        $this->requires(WebManagePermission::SERVER_TOKENS_EDIT);

        $serverToken->delete();

        return to_route(RoutesWebAdmin::MANAGE_SERVER_TOKENS_INDEX)
            ->with(['success' => 'Server token deleted successfully.']);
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
