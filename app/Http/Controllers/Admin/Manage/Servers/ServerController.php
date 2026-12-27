<?php

namespace App\Http\Controllers\Admin\Manage\Servers;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\Admin\SortsAdminLists;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Servers\AdminServerData;
use App\Http\Data\Admin\Manage\Servers\AdminServerEditPageData;
use App\Http\Data\Admin\Manage\Servers\AdminServerListPageData;
use App\Http\Requests\Admin\Manage\ServerRequest;
use App\Http\Routes\RoutesWebAdmin;
use App\Models\Server;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class ServerController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use SortsAdminLists;

    public function index(Request $request): Response
    {
        $this->requires(WebManagePermission::SERVERS_VIEW);

        $sortableColumns = [
            'id' => 'id',
            'name' => 'name',
            'ip' => 'ip',
            'port' => 'port',
        ];
        $sortState = $this->adminListSortState($request, $sortableColumns);

        $query = Server::query();
        $this->applyAdminListSort($query, $sortableColumns, $sortState, 'created_at');
        $servers = $query->get()
            ->map(fn (Server $server): AdminServerData => AdminServerData::fromModel($server));

        return $this->inertiaRender('Servers/ServerList', new AdminServerListPageData(
            ...$sortState,
            servers: $servers->all(),
        ));
    }

    public function create(Request $request): Response
    {
        $this->requires(WebManagePermission::SERVERS_EDIT);

        return $this->inertiaRender('Servers/ServerCreate');
    }

    public function store(ServerRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Server::create($validated);

        return to_route(RoutesWebAdmin::MANAGE_SERVERS_INDEX)
            ->with(['success' => 'Server created successfully.']);
    }

    public function edit(Server $server): Response
    {
        $this->requires(WebManagePermission::SERVERS_EDIT);

        return $this->inertiaRender('Servers/ServerEdit', new AdminServerEditPageData(
            server: AdminServerData::fromModel($server),
        ));
    }

    public function update(ServerRequest $request, Server $server): RedirectResponse
    {
        $validated = $request->validated();

        $server->update($validated);

        return to_route(RoutesWebAdmin::MANAGE_SERVERS_INDEX)
            ->with(['success' => 'Server updated successfully.']);
    }

    public function destroy(Request $request, Server $server): RedirectResponse
    {
        $this->requires(WebManagePermission::SERVERS_EDIT);

        $server->delete();

        return to_route(RoutesWebAdmin::MANAGE_SERVERS_INDEX)
            ->with(['success' => 'Server deleted successfully.']);
    }
}
