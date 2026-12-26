<?php

namespace App\Domains\MinecraftBanAppeals;

use App\Http\Routes\RoutesWebFront;
use App\Models\BanAppeal;
use Illuminate\Support\Facades\URL;

/**
 * A signed link, so the appellant can open the appeal from their email without signing in.
 */
final class BanAppealSignedUrl
{
    public static function for(BanAppeal $banAppeal): string
    {
        return URL::signedRoute(RoutesWebFront::FRONT_APPEAL_SHOW, ['banAppeal' => $banAppeal]);
    }
}
