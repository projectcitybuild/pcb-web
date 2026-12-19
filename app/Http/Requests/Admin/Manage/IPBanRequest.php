<?php

namespace App\Http\Requests\Admin\Manage;

use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\Permissions\WebManagePermission;
use Illuminate\Contracts\Validation\ValidationRule;

class IPBanRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::IP_BANS_EDIT;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'banner_uuid' => ['required', new MinecraftUUIDRule],
            'banner_alias' => ['required'],
            'ip_address' => 'required',
            'reason' => 'required',
            'created_at' => ['required', 'date'],
        ];
    }
}
