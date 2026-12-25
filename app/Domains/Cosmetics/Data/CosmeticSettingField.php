<?php

namespace App\Domains\Cosmetics\Data;

use Illuminate\Validation\Rule;

/**
 * One setting of a cosmetic: what kind of value it takes, and its limits.
 */
final readonly class CosmeticSettingField
{
    /**
     * @param  list<string>  $options  The permitted values of a choice
     * @param  array<string, self>  $fields  The settings inside a group
     */
    private function __construct(
        public CosmeticSettingKind $kind,
        public bool $isRequired = true,
        public float $min = 0,
        public float $max = 0,
        public array $options = [],
        public array $fields = [],
    ) {}

    public static function text(int $max, bool $isRequired = true): self
    {
        return new self(CosmeticSettingKind::TEXT, $isRequired, max: $max);
    }

    public static function color(): self
    {
        return new self(CosmeticSettingKind::COLOR);
    }

    /** More than one color makes a gradient. */
    public static function colors(int $max): self
    {
        return new self(CosmeticSettingKind::COLORS, min: 1, max: $max);
    }

    public static function integer(int $min, int $max): self
    {
        return new self(CosmeticSettingKind::INTEGER, min: $min, max: $max);
    }

    public static function number(float $min, float $max, bool $isRequired = true): self
    {
        return new self(CosmeticSettingKind::NUMBER, $isRequired, min: $min, max: $max);
    }

    /** @param list<string> $options */
    public static function choice(array $options): self
    {
        return new self(CosmeticSettingKind::CHOICE, options: $options);
    }

    /** The name of something in Minecraft, such as an item or a sound. */
    public static function resource(bool $isRequired = true): self
    {
        return new self(CosmeticSettingKind::RESOURCE, $isRequired, max: 100);
    }

    /** @param array<string, self> $extraFields */
    public static function particle(array $extraFields = []): self
    {
        return new self(CosmeticSettingKind::PARTICLE, fields: [
            'type' => self::choice(array_column(CosmeticParticle::cases(), 'value')),
            'colors' => self::colors(max: 2),
            ...$extraFields,
        ]);
    }

    /**
     * @return array<string, list<mixed>> Validation rules by path
     */
    public function rules(string $path): array
    {
        $presence = $this->isRequired ? 'required' : 'sometimes';

        return match ($this->kind) {
            // Control characters and Minecraft's formatting sign would break the chat
            CosmeticSettingKind::TEXT => [$path => [$presence, 'string', "max:{$this->max}", 'not_regex:/[\p{Cc}§]/u']],
            CosmeticSettingKind::COLOR => [$path => [$presence, ...self::colorRules()]],
            CosmeticSettingKind::COLORS => [
                $path => [$presence, 'list', "between:{$this->min},{$this->max}"],
                "{$path}.*" => self::colorRules(),
            ],
            CosmeticSettingKind::INTEGER => [$path => [$presence, 'integer:strict', "between:{$this->min},{$this->max}"]],
            CosmeticSettingKind::NUMBER => [$path => [$presence, 'numeric:strict', "between:{$this->min},{$this->max}"]],
            CosmeticSettingKind::CHOICE => [$path => [$presence, 'string', Rule::in($this->options)]],
            CosmeticSettingKind::RESOURCE => [$path => [$presence, 'string', "max:{$this->max}", 'regex:/\A[a-z0-9_.\/-]+\z/']],
            CosmeticSettingKind::PARTICLE => $this->particleRules($path, $presence),
        };
    }

    /**
     * Unknown settings are refused, because PCBridge would silently ignore them.
     *
     * @param  array<string, self>  $fields
     * @return array<string, list<mixed>>
     */
    public static function groupRules(string $path, array $fields): array
    {
        $rules = [$path => ['required', 'array:'.implode(',', array_keys($fields))]];
        foreach ($fields as $name => $field) {
            $rules = [...$rules, ...$field->rules("{$path}.{$name}")];
        }

        return $rules;
    }

    /** @return array<string, list<mixed>> */
    private function particleRules(string $path, string $presence): array
    {
        $rules = self::groupRules($path, $this->fields);
        $rules[$path][0] = $presence;
        // Only dust has colors
        $dust = CosmeticParticle::DUST->value;
        array_splice($rules["{$path}.colors"], 0, 1, [
            "required_if:{$path}.type,{$dust}",
            "prohibited_unless:{$path}.type,{$dust}",
        ]);

        return $rules;
    }

    /** @return list<string> */
    private static function colorRules(): array
    {
        return ['string', 'regex:/\A#[0-9a-fA-F]{6}\z/'];
    }
}
