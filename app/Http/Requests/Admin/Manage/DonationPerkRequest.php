<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Permissions\WebManagePermission;
use Illuminate\Contracts\Validation\ValidationRule;

class DonationPerkRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::DONATIONS_EDIT;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'donation_id' => ['required', 'integer', 'exists:donations,id'],
            'donation_tier_id' => ['nullable', 'integer', 'exists:donation_tiers,id'],
            'is_active' => ['required', 'boolean'],
            'expires_at' => ['nullable', 'date'],
        ];
    }
}
