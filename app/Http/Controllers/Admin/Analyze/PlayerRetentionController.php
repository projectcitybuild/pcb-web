<?php

namespace App\Http\Controllers\Admin\Analyze;

use App\Domains\MinecraftStats\Queries\PlayerRetentionQuery;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebAnalyzePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Analyze\AdminPlayerRetentionPageData;
use Illuminate\Http\Request;
use Inertia\Response;

final class PlayerRetentionController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use ValidatesDayRange;

    public function index(Request $request, PlayerRetentionQuery $retention): Response
    {
        $this->requires(WebAnalyzePermission::VIEW);

        $range = $this->dayRange($request->validate($this->dayRangeRules($request)));

        $newPlayers = $retention->recentNewPlayers();

        return $this->inertiaRender('PlayerRetention/PlayerRetentionDashboard', new AdminPlayerRetentionPageData(
            ...$retention->activity($range),
            filters: [
                'from' => $range->firstDay->toDateString(),
                'to' => $range->lastDay->toDateString(),
            ],
            cohorts: $newPlayers['cohorts'],
            retentionFunnel: $newPlayers['retentionFunnel'],
            lapsedRegulars: $retention->lapsedRegulars(),
        ));
    }
}
