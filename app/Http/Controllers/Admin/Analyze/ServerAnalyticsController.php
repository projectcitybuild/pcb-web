<?php

namespace App\Http\Controllers\Admin\Analyze;

use App\Domains\MinecraftStats\Queries\ServerAnalyticsQuery;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\AdminServerAnalyticsPageData;
use Illuminate\Http\Request;
use Inertia\Response;

final class ServerAnalyticsController extends WebController
{
    use RendersAdminApp;
    use ValidatesDayRange;

    public function index(Request $request, ServerAnalyticsQuery $analytics): Response
    {
        if (! $request->user()->isAdmin()) {
            abort(403);
        }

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
