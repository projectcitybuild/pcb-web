<?php

namespace App\Domains\StaffApplications\Data;

enum StaffTeam: string
{
    case TECHNICAL = 'technical';
    case EVENTS = 'events';
    case MARKETING = 'marketing';

    public function humanReadable(): string
    {
        return match ($this) {
            self::TECHNICAL => 'Technical',
            self::EVENTS => 'Events',
            self::MARKETING => 'Marketing',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::TECHNICAL => 'Technical configuration, support, programming',
            self::EVENTS => 'Create and run exciting community events',
            self::MARKETING => 'Create innovative and engaging social content',
        };
    }
}
