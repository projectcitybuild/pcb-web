<?php

namespace App\Domains\MinecraftItemContentModeration\Data;

enum ItemContentType: string
{
    case SIGN = 'sign';
    case BOOK = 'book';
    case ITEM_RENAME = 'item_rename';
    case MAIL = 'mail';
}
