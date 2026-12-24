<?php

namespace App\Http\Requests\Admin\Manage;

use App\Core\Rules\DiscourseUsernameRule;
use App\Domains\AccountDeletion\Rules\NotAwaitingDeletion;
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
                $this->canKeepHiddenEmail() ? 'nullable' : 'required',
                'email',
                Rule::unique(Account::tableName(), 'email')->ignore($account),
                new NotAwaitingDeletion,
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

    /**
     * Staff who cannot see the current email leave it blank to keep it.
     */
    private function canKeepHiddenEmail(): bool
    {
        return $this->route('account') !== null
            && ! $this->can(WebManagePermission::ACCOUNTS_VIEW_EMAIL);
    }
}
