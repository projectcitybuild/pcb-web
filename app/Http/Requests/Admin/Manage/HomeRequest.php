<?php

namespace App\Http\Requests\Admin\Manage;

use App\Core\Domains\MinecraftCoordinate\ValidatesCoordinates;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\Permissions\WebManagePermission;
use App\Models\MinecraftHome;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class HomeRequest extends ManageFormRequest
{
    use ValidatesCoordinates;

    protected function permission(): WebManagePermission
    {
        return WebManagePermission::HOMES_EDIT;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'alpha_dash', Rule::unique(MinecraftHome::tableName())->ignore($this->route('home'))],
            'player_uuid' => ['required', new MinecraftUUIDRule],
            'player_alias' => ['required'],
            ...$this->coordinateRules,
        ];
    }
}
