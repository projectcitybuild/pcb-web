<?php

namespace App\Http\Data\Admin;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

class AdminSharedPagePropsData extends Data
{
    /**
     * @param  list<string>|null  $permissions
     */
    public function __construct(
        public Optional|AdminAccountSummaryData|null $signed_in_account,
        public Optional|string|null $success,
        public Optional|int|null $pending_appeals,
        public Optional|int|null $pending_build_rank_apps,
        public Optional|int|null $pending_player_reports,
        public Optional|int|null $pending_security_alerts,
        public Optional|int|null $pending_staff_apps,
        public bool $is_admin,
        public Optional|array|null $permissions,
    ) {}

    public static function serializeProp(string $name, mixed $value): mixed
    {
        return self::from([
            'is_admin' => false,
            $name => $value,
        ])->toArray()[$name] ?? null;
    }
}
