<?php

namespace App\Domains\StaffApplications\Data;

/**
 * Project City Build services an applicant can say they use regularly.
 */
enum PcbService: string
{
    case MINECRAFT = 'minecraft';
    case WEBSITE = 'website';
    case DISCORD = 'discord';

    public function humanReadable(): string
    {
        return match ($this) {
            self::MINECRAFT => 'Minecraft (in-game)',
            self::WEBSITE => 'Website',
            self::DISCORD => 'Discord',
        };
    }
}
