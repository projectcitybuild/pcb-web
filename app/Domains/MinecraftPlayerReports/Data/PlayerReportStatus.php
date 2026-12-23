<?php

namespace App\Domains\MinecraftPlayerReports\Data;

enum PlayerReportStatus: string
{
    case OPEN = 'open';
    case COMPLETED = 'completed';
}
