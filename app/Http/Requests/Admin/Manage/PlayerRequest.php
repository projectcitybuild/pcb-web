<?php

namespace App\Http\Requests\Admin\Manage;

use App\Core\Domains\MinecraftUUID\Data\MinecraftUUID;
use App\Core\Domains\MinecraftUUID\Rules\MinecraftUUIDRule;
use App\Domains\Permissions\WebManagePermission;
use App\Models\Account;
use App\Models\MinecraftPlayer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PlayerRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::PLAYERS_EDIT;
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $existing = MinecraftPlayer::whereUuid(MinecraftUUID::tryParse($this->input('uuid')));
                $currentPlayer = $this->route('player');

                if ($currentPlayer !== null) {
                    $existing->whereNot(MinecraftPlayer::primaryKey(), $currentPlayer->id);
                }

                if ($existing->exists()) {
                    $validator->errors()->add('uuid', 'A player already exists with this UUID');
                }
            },
        ];
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'uuid' => ['required', new MinecraftUUIDRule],
            'alias' => ['required', 'string'],
            'nickname' => 'nullable',
            'account_id' => ['nullable', Rule::exists(Account::tableName(), 'id')->whereNull('deleted_at')],
        ];
    }
}
