<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Permissions\WebManagePermission;
use App\Models\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class RoleRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::ROLES_EDIT;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isUpdate = $this->route('role') !== null;

        return [
            'name' => ['required', 'string', Rule::unique(Role::tableName())->ignore($this->route('role'))],
            'alias' => [],
            // The group gives permissions in game, so staff could give themselves more by changing it
            'minecraft_name' => $this->user()->isAdmin()
                ? [
                    ...($isUpdate ? ['string'] : []),
                    Rule::unique(Role::tableName(), 'minecraft_name')->ignore($this->route('role')),
                ]
                : ['exclude'],
            'minecraft_display_name' => [],
            'minecraft_hover_text' => [],
            'additional_homes' => ['required', 'int', 'gte:0'],
            'role_type' => [],
            'display_priority' => $isUpdate ? ['nullable', 'int'] : ['int'],
        ];
    }
}
