<?php

namespace App\Http\Controllers\Admin\Analyze;

use App\Domains\MinecraftStats\Queries\NewPlayerFunnelQuery;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebAnalyzePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Analyze\AdminNewPlayerFunnelPageData;
use Illuminate\Http\Request;
use Inertia\Response;

final class NewPlayerFunnelController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use ValidatesDayRange;

    public function index(Request $request, NewPlayerFunnelQuery $funnel): Response
    {
        $this->requires(WebAnalyzePermission::VIEW);

        $range = $this->dayRange($request->validate($this->dayRangeRules($request)));

        return $this->inertiaRender('NewPlayers/NewPlayerFunnel', new AdminNewPlayerFunnelPageData(
            filters: [
                'from' => $range->firstDay->toDateString(),
                'to' => $range->lastDay->toDateString(),
            ],
            steps: $funnel->steps($range),
        ));
    }
}
