<?php

namespace App\Http\Controllers\Admin\Analyze;

use App\Domains\MinecraftStats\Queries\PlacePopularityQuery;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebAnalyzePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Analyze\AdminPlacePopularityPageData;
use Illuminate\Http\Request;
use Inertia\Response;

final class PlacePopularityController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use ValidatesDayRange;

    public function index(Request $request, PlacePopularityQuery $popularity): Response
    {
        $this->requires(WebAnalyzePermission::VIEW);

        $range = $this->dayRange($request->validate($this->dayRangeRules($request)));

        return $this->inertiaRender('WorldsAndWarps/WorldsAndWarpsDashboard', new AdminPlacePopularityPageData(
            filters: [
                'from' => $range->firstDay->toDateString(),
                'to' => $range->lastDay->toDateString(),
            ],
            worlds: $popularity->worlds($range),
            routes: $popularity->routes($range),
            warps: $popularity->warps($range),
        ));
    }
}
