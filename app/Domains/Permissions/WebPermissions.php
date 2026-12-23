<?php

namespace App\Domains\Permissions;

final class WebPermissions
{
    /**
     * @return list<string> Every web permission that a role can grant, in alphabetical order
     */
    public static function names(): array
    {
        return collect([...WebAnalyzePermission::cases(), ...WebManagePermission::cases(), ...WebReviewPermission::cases()])
            ->map(fn (WebAnalyzePermission|WebManagePermission|WebReviewPermission $permission): string => $permission->value)
            ->sort()
            ->values()
            ->all();
    }
}
