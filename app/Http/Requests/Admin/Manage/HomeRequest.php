<?php

namespace App\Http\Requests\Admin\Manage;

use App\Core\Domains\MinecraftCoordinate\ValidatesCoordinates;
use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\Permissions\WebManagePermission;
use App\Models\MinecraftHome;
use App\Models\MinecraftPlayer;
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
            // Names only need to be unique among the homes of the player the home will belong to.
            'name' => [
                'required',
                'string',
                'alpha_dash',
                Rule::unique(MinecraftHome::tableName())
                    ->where('player_id', $this->submittedPlayerId())
                    ->ignore($this->route('home')),
            ],
            'player_uuid' => ['required', new MinecraftUUIDRule],
            'player_alias' => ['required'],
            ...$this->worldUuidCoordinateRules,
            // Staff choose an existing world. Only the Minecraft server adds unknown ones.
            'world_uuid' => ['required', 'uuid', Rule::exists('minecraft_worlds', 'uuid')],
        ];
    }

    /**
     * The submitted player's ID, or 0 for a player that does not exist yet and so has no homes.
     */
    private function submittedPlayerId(): int
    {
        $uuid = MinecraftUUID::tryParse((string) $this->input('player_uuid'));

        return $uuid === null ? 0 : (int) MinecraftPlayer::whereUuid($uuid)->value('id');
    }
}
