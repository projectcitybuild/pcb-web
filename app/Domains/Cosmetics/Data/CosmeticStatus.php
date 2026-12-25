<?php

namespace App\Domains\Cosmetics\Data;

use App\Models\Cosmetic;

enum CosmeticStatus: string
{
    case DRAFT = 'draft';
    case CHANGED = 'changed';
    case PUBLISHED = 'published';
    case RETIRED = 'retired';

    public static function of(Cosmetic $cosmetic): self
    {
        return match (true) {
            $cosmetic->retired_at !== null => self::RETIRED,
            $cosmetic->publishedRevision === null => self::DRAFT,
            $cosmetic->latestRevision->published_at === null => self::CHANGED,
            default => self::PUBLISHED,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::CHANGED => 'Unpublished changes',
            self::PUBLISHED => 'Published',
            self::RETIRED => 'Retired',
        };
    }
}
