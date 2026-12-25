<?php

namespace App\Domains\Cosmetics\Data;

enum CosmeticSettingKind: string
{
    case TEXT = 'text';
    case COLOR = 'color';
    case COLORS = 'colors';
    case INTEGER = 'integer';
    case NUMBER = 'number';
    case CHOICE = 'choice';
    case RESOURCE = 'resource';
    case PARTICLE = 'particle';
}
