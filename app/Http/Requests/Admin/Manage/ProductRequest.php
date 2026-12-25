<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Permissions\WebManagePermission;
use App\Models\StripeProduct;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ProductRequest extends ManageFormRequest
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
        $isUpdate = $this->route('product') !== null;

        return [
            ...($isUpdate ? [] : [
                'price_id' => ['required', 'string', 'max:191', 'starts_with:price_', Rule::unique(StripeProduct::tableName())],
                'currency_amount' => ['required', 'integer', 'between:1,1000000'],
            ]),
            'name' => ['required', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_listed' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array{name: string, description?: string|null, is_listed: bool}
     */
    public function productAttributes(): array
    {
        return $this->safe()->only(['name', 'description', 'is_listed']);
    }
}
