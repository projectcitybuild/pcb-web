<?php

namespace App\Http\Controllers\Admin\Analyze;

use App\Domains\MinecraftStats\Queries\ServerAnalyticsQuery;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebAnalyzePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Analyze\AdminServerAnalyticsPageData;
use Illuminate\Http\Request;
use Inertia\Response;

final class ServerAnalyticsController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use ValidatesDayRange;

    public function index(Request $request, ServerAnalyticsQuery $analytics): Response
    {
        $this->requires(WebAnalyzePermission::VIEW);

        $range = $this->dayRange($request->validate($this->dayRangeRules($request)));

        return $this->inertiaRender('Server/ServerDashboard', new AdminServerAnalyticsPageData(
            ...$analytics->playersOnline($range),
            filters: [
                'from' => $range->firstDay->toDateString(),
                'to' => $range->lastDay->toDateString(),
            ],
            worldPlayTime: $analytics->worldPlayTime(),
            gameModePlayTime: $analytics->survivalAndCreativePlayTime(),
        ));
    }
}
