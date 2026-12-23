<?php

namespace App\Domains\MinecraftItemContentModeration\Contracts;

use App\Domains\MinecraftItemContentModeration\Data\ItemContentModerationResultData;

interface ItemContentModerationProvider
{
    /**
     * @param  array<string, string>  $textFields
     * @return list<ItemContentModerationResultData>
     */
    public function scan(array $textFields): array;
}
