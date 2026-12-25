<?php

namespace App\Http\Requests\Admin\Manage;

use App\Core\Domains\MinecraftCoordinate\ValidatesCoordinates;
use App\Domains\Permissions\WebManagePermission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class WarpRequest extends ManageFormRequest
{
    use ValidatesCoordinates;

    protected function permission(): WebManagePermission
    {
        return WebManagePermission::WARPS_EDIT;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'alpha_dash', Rule::unique('minecraft_warps')->ignore($this->route('warp'))],
            ...$this->worldUuidCoordinateRules,
            // Staff choose an existing world. Only the Minecraft server adds unknown ones.
            'world_uuid' => ['required', 'uuid', Rule::exists('minecraft_worlds', 'uuid')],
        ];
    }
}
