<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Perks\Data\PerkStacking;
use App\Domains\Permissions\WebManagePermission;
use App\Models\Cosmetic;
use App\Models\Perk;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class PerkRequest extends ManageFormRequest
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
        /** @var Perk|null $perk */
        $perk = $this->route('perk');

        return [
            'name' => ['required', 'string', 'max:191', Rule::unique(Perk::tableName())->ignore($perk)],
            'description' => ['nullable', 'string', 'max:1000'],
            'additional_homes' => ['required', 'integer', 'between:0,1000'],
            'stacking' => [
                'required',
                Rule::enum(PerkStacking::class),
                // Existing grants were created under the current mode, so they would change meaning
                ...($perk?->grants()->exists() ? [Rule::in([$perk->stacking->value])] : []),
            ],
            'max_quantity' => ['nullable', 'integer', 'between:1,1000', 'prohibited_unless:stacking,'.PerkStacking::STACK->value],
            'permission_nodes' => ['present', 'array'],
            'permission_nodes.*' => ['string', 'distinct', Rule::in(config('perks.allowed_permission_nodes'))],
            'cosmetic_ids' => ['present', 'array'],
            'cosmetic_ids.*' => ['integer', 'distinct', Rule::in(Cosmetic::grantableBy($perk ?? new Perk)->pluck('id'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'stacking.in' => 'This cannot be changed once an account has been given the perk.',
            'max_quantity.prohibited_unless' => 'Only a stackable perk can have a limit.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function perkAttributes(): array
    {
        return [
            'max_quantity' => null,
            ...$this->safe()->except(['permission_nodes', 'cosmetic_ids']),
        ];
    }

    /**
     * @return list<string>
     */
    public function permissionNodes(): array
    {
        return array_values($this->validated('permission_nodes'));
    }

    /**
     * @return list<int>
     */
    public function cosmeticIds(): array
    {
        return array_map(intval(...), array_values($this->validated('cosmetic_ids')));
    }
}
