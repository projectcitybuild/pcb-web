<?php

namespace App\Domains\MinecraftPlayerReports\Data;

enum PlayerReportVisibility: string
{
    case STANDARD = 'standard';
    case ADMINISTRATORS = 'administrators';
}
