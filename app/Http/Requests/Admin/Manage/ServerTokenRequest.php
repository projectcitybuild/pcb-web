<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Permissions\WebManagePermission;
use Illuminate\Contracts\Validation\ValidationRule;

class ServerTokenRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::SERVER_TOKENS_EDIT;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...($this->route('server_token') === null ? ['token' => ['required', 'string']] : []),
            'description' => ['required', 'string'],
            'allowed_ips' => ['nullable', 'string'],
            'server_id' => ['required', 'integer', 'exists:minecraft_servers,id'],
        ];
    }
}
