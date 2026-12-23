<?php

namespace App\Http\Requests\Admin\Manage;

use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\MinecraftBans\Data\UnbanType;
use App\Domains\Permissions\WebManagePermission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class PlayerBanRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::UUID_BANS_EDIT;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'banned_uuid' => ['required', new MinecraftUUIDRule],
            'banned_alias' => ['required', 'string'],
            'banner_uuid' => ['nullable', new MinecraftUUIDRule],
            'banner_alias' => ['nullable', 'string'],
            'reason' => 'required',
            'additional_info' => 'nullable',
            'expires_at' => ['nullable', 'date'],
            'created_at' => ['required', 'date'],
        ];

        if ($this->route('player_ban') === null) {
            return $rules;
        }

        return [
            ...$rules,
            'unbanned_at' => ['nullable', 'date'],
            'unbanner_uuid' => ['nullable', new MinecraftUUIDRule],
            'unbanner_alias' => ['nullable', 'string'],
            'unban_type' => ['nullable', Rule::in(UnbanType::values())],
        ];
    }
}
