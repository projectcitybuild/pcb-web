<?php

namespace App\Http\Requests\Admin\Manage;

use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\Permissions\WebManagePermission;
use Illuminate\Contracts\Validation\ValidationRule;

class WarningRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::WARNINGS_EDIT;
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('warning') === null) {
            $this->merge([
                'weight' => 1,
                'is_acknowledged' => false,
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'warned_uuid' => ['required', new MinecraftUUIDRule],
            'warned_alias' => ['required', 'string'],
            'warner_uuid' => ['required', new MinecraftUUIDRule],
            'warner_alias' => ['required', 'string'],
            ...($this->route('warning') === null ? ['weight' => ['required', 'numeric']] : []),
            'reason' => ['required', 'string'],
            'additional_info' => ['nullable', 'string'],
            'created_at' => ['required', 'date'],
        ];
    }
}
