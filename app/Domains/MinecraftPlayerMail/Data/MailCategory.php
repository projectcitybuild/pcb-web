<?php

namespace App\Domains\MinecraftPlayerMail\Data;

enum MailCategory: string
{
    case DIRECT = 'direct';
    case ANNOUNCEMENT = 'announcement';
    case SYSTEM = 'system';
}
