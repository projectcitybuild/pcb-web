<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Permissions\WebManagePermission;
use Illuminate\Contracts\Validation\ValidationRule;

class BadgeRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::BADGES_EDIT;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'list_hidden' => $this->boolean('list_hidden'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string'],
            'unicode_icon' => ['required', 'string'],
            'list_hidden' => ['boolean'],
        ];
    }
}
