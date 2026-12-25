<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Cosmetics\CosmeticId;
use App\Domains\Cosmetics\Data\CosmeticSettingField;
use App\Domains\Cosmetics\Data\CosmeticSlot;
use App\Domains\Permissions\WebManagePermission;
use App\Models\Cosmetic;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CosmeticRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::SHOP_EDIT;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // The key can't change, because perks and loadouts refer to it
            ...($this->cosmetic() === null ? [
                'slot' => ['required', Rule::enum(CosmeticSlot::class)],
                'key' => ['bail', 'required', 'string', $this->isNewKey(...)],
            ] : []),
            'name' => ['required', 'string', 'max:50', 'not_regex:/[\p{Cc}§]/u'],
            'is_published' => ['required', 'boolean'],
            ...$this->settingRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect($this->settingRules())
            ->keys()
            ->mapWithKeys(fn (string $path): array => [
                $path => str_ends_with($path, '.*') ? 'color' : Str::of($path)->afterLast('.')->replace('_', ' ')->toString(),
            ])
            ->all();
    }

    public function cosmeticKey(): string
    {
        return $this->cosmetic()->key ?? "{$this->validated('slot')}.{$this->validated('key')}";
    }

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        return $this->validated('settings');
    }

    private function cosmetic(): ?Cosmetic
    {
        return $this->route('cosmetic');
    }

    private function slot(): ?CosmeticSlot
    {
        $cosmetic = $this->cosmetic();

        return $cosmetic === null
            ? CosmeticSlot::tryFrom($this->string('slot')->toString())
            : CosmeticSlot::fromCosmeticId($cosmetic->key);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function settingRules(): array
    {
        $slot = $this->slot();

        return $slot === null ? [] : CosmeticSettingField::groupRules('settings', $slot->fields());
    }

    /**
     * Saving a key that exists would change that cosmetic, so a new one must not reuse it.
     */
    private function isNewKey(string $attribute, string $value, Closure $fail): void
    {
        $slot = $this->slot();
        if ($slot === null) {
            return;
        }

        $key = "{$slot->value}.{$value}";
        if (preg_match(CosmeticId::PATTERN, $key) !== 1) {
            $fail('Use up to 60 lowercase letters, numbers and underscores, and start with a letter or a number.');
        } elseif (Cosmetic::where('key', $key)->exists()) {
            $fail('Another cosmetic of this type already has this ID.');
        }
    }
}
