<?php

namespace App\Domains\Cosmetics\Data;

use App\Domains\Cosmetics\Data\CosmeticSettingField as Field;
use App\Domains\Cosmetics\Exceptions\InvalidCosmeticException;
use Illuminate\Support\Facades\Validator;

/**
 * A place for one cosmetic, such as a trail or a pet. The slot decides which settings its cosmetics have.
 *
 * PCBridge has the code that shows each slot in-game, and enforces the same limits. When the settings change in a way
 * that an older plugin would misread, increase the schema version, and add support to PCBridge first.
 */
enum CosmeticSlot: string
{
    public const int SCHEMA_VERSION = 1;

    case NAME_COLOR = 'name_color';
    case TAB_NAME = 'tab_name';
    case TITLE = 'title';
    case CHAT_ICON = 'chat_icon';
    case CHAT_COLOR = 'chat_color';
    case JOIN_MESSAGE = 'join_message';
    case LEAVE_MESSAGE = 'leave_message';
    case TRAIL = 'trail';
    case FLIGHT_TRAIL = 'flight_trail';
    case ELYTRA_TRAIL = 'elytra_trail';
    case AURA = 'aura';
    case TELEPORT = 'teleport';
    case HAT = 'hat';
    case BACK = 'back';
    case PET = 'pet';

    public static function fromCosmeticId(string $cosmeticId): ?self
    {
        return self::tryFrom(strstr($cosmeticId, '.', before_needle: true) ?: '');
    }

    public function label(): string
    {
        return match ($this) {
            self::NAME_COLOR => 'Name color',
            self::TAB_NAME => 'Tab list name',
            self::TITLE => 'Chat title',
            self::CHAT_ICON => 'Chat icon',
            self::CHAT_COLOR => 'Chat color',
            self::JOIN_MESSAGE => 'Join message',
            self::LEAVE_MESSAGE => 'Leave message',
            self::TRAIL => 'Walking trail',
            self::FLIGHT_TRAIL => 'Flying trail',
            self::ELYTRA_TRAIL => 'Elytra trail',
            self::AURA => 'Aura',
            self::TELEPORT => 'Teleport effect',
            self::HAT => 'Hat',
            self::BACK => 'Back item',
            self::PET => 'Pet',
        };
    }

    /** @return array<string, Field> */
    public function fields(): array
    {
        return match ($this) {
            self::NAME_COLOR, self::CHAT_COLOR => ['colors' => Field::colors(max: 8)],
            self::TAB_NAME => [
                'colors' => Field::colors(max: 8),
                'prefix' => Field::text(max: 8, isRequired: false),
                'suffix' => Field::text(max: 8, isRequired: false),
            ],
            // Never imitate a role of the server, because players would think that the owner is staff
            self::TITLE => ['text' => Field::text(max: 24), 'colors' => Field::colors(max: 8)],
            self::CHAT_ICON => ['icon' => Field::text(max: 4), 'colors' => Field::colors(max: 8)],
            // The name of the player goes between the two texts
            self::JOIN_MESSAGE, self::LEAVE_MESSAGE => [
                'before' => Field::text(max: 60, isRequired: false),
                'after' => Field::text(max: 60, isRequired: false),
                'color' => Field::color(),
                'name_color' => Field::color(),
            ],
            self::TRAIL, self::FLIGHT_TRAIL, self::ELYTRA_TRAIL => ['particle' => Field::particle([
                'count' => Field::integer(min: 1, max: 8),
                'spread' => Field::number(min: 0, max: 1),
                'speed' => Field::number(min: 0, max: 0.5),
            ])],
            self::AURA => [
                // The speed also selects the color of notes
                'particle' => Field::particle(['speed' => Field::number(min: 0, max: 1, isRequired: false)]),
                'shape' => Field::choice(['ring', 'helix', 'halo', 'orbit']),
            ],
            self::TELEPORT => [
                'particle' => Field::particle([
                    'count' => Field::integer(min: 1, max: 60),
                    'spread' => Field::number(min: 0, max: 2),
                    'speed' => Field::number(min: 0, max: 1),
                ]),
                'sound' => Field::resource(isRequired: false),
                'sound_pitch' => Field::number(min: 0.5, max: 2, isRequired: false),
            ],
            self::HAT => ['item' => Field::resource()],
            self::BACK => [
                'item' => Field::resource(),
                'scale' => Field::number(min: 0.1, max: 1.5),
                'tilt' => Field::number(min: -180, max: 180),
            ],
            self::PET => ['mob' => Field::choice([
                'allay', 'axolotl', 'bee', 'cat', 'chicken', 'fox', 'panda', 'parrot', 'rabbit', 'snow_fox', 'wolf',
            ])],
        };
    }

    /**
     * @param  array<string, mixed>  $settings
     *
     * @throws InvalidCosmeticException
     */
    public function validate(array $settings): void
    {
        InvalidCosmeticException::throwIfInvalid(
            Validator::make(['settings' => $settings], Field::groupRules('settings', $this->fields())),
        );
    }
}
