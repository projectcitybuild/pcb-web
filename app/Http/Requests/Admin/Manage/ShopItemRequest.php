<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Permissions\WebManagePermission;
use App\Models\Perk;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ShopItemRequest extends ManageFormRequest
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
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'integer', 'between:1,1000000'],
            'is_listed' => ['required', 'boolean'],
            'perks' => ['required', 'array', 'min:1'],
            'perks.*.perk_id' => ['required', 'integer', 'distinct', Rule::exists(Perk::tableName(), 'id')],
            'perks.*.duration_months' => ['nullable', 'integer', 'between:1,120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'perks.*.perk_id' => 'perk',
            'perks.*.duration_months' => 'duration',
        ];
    }

    /**
     * @return array{name: string, description?: string|null, price: int, is_listed: bool}
     */
    public function itemAttributes(): array
    {
        return [...$this->safe()->only(['name', 'description', 'is_listed']), 'price' => $this->integer('price')];
    }

    /**
     * @return list<array{perk_id: int, duration_months: int|null}>
     */
    public function perks(): array
    {
        return collect($this->validated('perks'))
            ->map(fn (array $perk): array => [
                'perk_id' => (int) $perk['perk_id'],
                'duration_months' => isset($perk['duration_months']) ? (int) $perk['duration_months'] : null,
            ])
            ->values()
            ->all();
    }
}
