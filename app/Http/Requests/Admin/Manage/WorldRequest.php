<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Permissions\WebManagePermission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class WorldRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::WORLDS_EDIT;
    }

    /**
     * World times are recorded against lowercase UUIDs, so match that format.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('uuid'))) {
            $this->merge(['uuid' => strtolower($this->input('uuid'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191', Rule::unique('minecraft_worlds')->ignore($this->route('world'))],
            'uuid' => ['required', 'uuid', Rule::unique('minecraft_worlds')->ignore($this->route('world'))],
        ];
    }
}
