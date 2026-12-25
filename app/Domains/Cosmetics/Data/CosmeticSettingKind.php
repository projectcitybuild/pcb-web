<?php

namespace App\Domains\Cosmetics\Data;

enum CosmeticSettingKind
{
    case TEXT;
    case COLOR;
    case COLORS;
    case INTEGER;
    case NUMBER;
    case CHOICE;
    case RESOURCE;
    case PARTICLE;
}
