<?php

namespace App\Http\Controllers\Admin\Manage\Permissions;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use App\Domains\Permissions\WebPermissions;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Manage\Permissions\AdminPermissionData;
use App\Http\Data\Admin\Manage\Permissions\AdminPermissionListPageData;
use Inertia\Response;

class PermissionsController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;

    public function index(): Response
    {
        $this->requires(WebManagePermission::PERMISSIONS_VIEW);

        return $this->inertiaRender('Permissions/PermissionList', new AdminPermissionListPageData(
            available_permissions: array_map(
                fn (string $name): AdminPermissionData => new AdminPermissionData($name),
                WebPermissions::names(),
            ),
        ));
    }
}
