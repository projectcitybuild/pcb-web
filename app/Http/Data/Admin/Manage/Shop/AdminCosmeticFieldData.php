<?php

namespace App\Http\Data\Admin\Manage\Shop;

use App\Domains\Cosmetics\Data\CosmeticSettingField;
use App\Domains\Cosmetics\Data\CosmeticSettingKind;
use Spatie\LaravelData\Data;

/**
 * Describes one setting, so the editor can show the correct input for it.
 */
final class AdminCosmeticFieldData extends Data
{
    /**
     * @param  list<string>  $options  The permitted values of a choice
     * @param  list<AdminCosmeticFieldData>  $fields  The settings inside a group
     */
    public function __construct(
        public string $name,
        public CosmeticSettingKind $kind,
        public bool $is_required,
        public float $min,
        public float $max,
        public array $options,
        public array $fields,
    ) {}

    /**
     * @param  array<string, CosmeticSettingField>  $fields
     * @return list<self>
     */
    public static function fromFields(array $fields): array
    {
        return array_map(fn (string $name, CosmeticSettingField $field): self => new self(
            name: $name,
            kind: $field->kind,
            is_required: $field->isRequired,
            min: $field->min,
            max: $field->max,
            options: $field->options,
            fields: self::fromFields($field->fields),
        ), array_keys($fields), array_values($fields));
    }
}
