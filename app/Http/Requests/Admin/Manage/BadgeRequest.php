<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class BadgeRequest extends FormRequest
{
    use AuthorizesPermissions;

    public function authorize(): bool
    {
        return $this->can(WebManagePermission::BADGES_EDIT);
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
