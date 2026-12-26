<?php

namespace App\Http\Controllers\Admin\Analyze;

use App\Domains\MinecraftStats\Queries\MonetizationQuery;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebAnalyzePermission;
use App\Domains\Permissions\WebManagePermission;
use App\Http\Controllers\Admin\RendersAdminApp;
use App\Http\Controllers\WebController;
use App\Http\Data\Admin\Analyze\AdminMonetizationPageData;
use Illuminate\Http\Request;
use Inertia\Response;

final class MonetizationController extends WebController
{
    use AuthorizesPermissions;
    use RendersAdminApp;
    use ValidatesDayRange;

    public function index(Request $request, MonetizationQuery $monetization): Response
    {
        $this->requires(WebAnalyzePermission::VIEW);
        // Not everybody who sees player statistics may see money
        $this->requires(WebManagePermission::DONATIONS_VIEW);

        $range = $this->dayRange($request->validate($this->dayRangeRules($request)));

        return $this->inertiaRender('Monetization/MonetizationDashboard', new AdminMonetizationPageData(
            ...$monetization->get($range),
            filters: [
                'from' => $range->firstDay->toDateString(),
                'to' => $range->lastDay->toDateString(),
            ],
        ));
    }
}
