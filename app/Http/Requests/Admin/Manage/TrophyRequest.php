<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Permissions\WebManagePermission;
use App\Models\Account;
use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class TrophyRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::TROPHIES_EDIT;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'account_id' => ['required', 'integer', Rule::exists(Account::tableName(), 'id')->whereNull('deleted_at')],
            'event_id' => ['nullable', 'integer', Rule::exists(Event::tableName(), 'id')],
            'event_name' => ['nullable', 'string', 'max:191', 'required_without:event_id', 'prohibits:event_id'],
            'placement' => ['nullable', 'integer', 'between:1,1000'],
            'awarded_on' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'account_id.required' => 'Choose an account.',
            'event_name.required_without' => 'Choose an event, or enter the name of one that is not listed.',
            'event_name.prohibits' => 'Enter a name only if the event is not listed.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function trophyAttributes(): array
    {
        return [
            'event_id' => null,
            'event_name' => null,
            'placement' => null,
            'awarded_on' => null,
            ...$this->validated(),
        ];
    }
}
