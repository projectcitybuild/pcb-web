<?php

namespace App\Http\Requests\Admin\Manage;

use App\Core\Rules\DiscourseUsernameRule;
use App\Domains\Permissions\WebManagePermission;
use App\Models\Account;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::ACCOUNTS_EDIT;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $account = $this->route('account');

        return [
            'email' => [
                'required',
                'email',
                Rule::unique(Account::tableName(), 'email')->ignore($account),
            ],
            'username' => [
                'required',
                new DiscourseUsernameRule,
                Rule::unique(Account::tableName(), 'username')->ignore($account),
            ],
            'password' => $account === null ? ['required', Password::defaults()] : ['nullable', Password::defaults()],
            'created_at' => ['required', 'date'],
        ];
    }
}
