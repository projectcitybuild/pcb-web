<?php

namespace App\Http\Data\Api\v3\Server;

use Dedoc\Scramble\Attributes\SchemaName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * Describes the metadata of an item content audit for the API contract. Signs send coordinates, books send
 * page_count, title and author, and renamed items send item_type and quantity.
 */
#[SchemaName('ItemContentAuditMetadata')]
final class ItemContentAuditMetadataData extends Data
{
    public function __construct(
        /** @format uuid */
        public Optional|string $world_uuid,
        public Optional|float $x,
        public Optional|float $y,
        public Optional|float $z,
        /** @var Optional|int<0, 100> */
        public Optional|int $page_count,
        public Optional|string $title,
        public Optional|string $author,
        public Optional|string $item_type,
        /** @var Optional|int<1, 127> */
        public Optional|int $quantity,
    ) {}
}
