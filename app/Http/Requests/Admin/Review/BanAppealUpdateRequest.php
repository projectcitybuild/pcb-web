<?php

namespace App\Http\Requests\Admin\Review;

use App\Domains\MinecraftBanAppeals\Data\BanAppealStatus;
use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebReviewPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BanAppealUpdateRequest extends FormRequest
{
    use AuthorizesPermissions;

    public function authorize(): bool
    {
        return $this->can(WebReviewPermission::BAN_APPEALS_DECIDE);
    }

    private function allowedStatuses(): Collection
    {
        return collect(BanAppealStatus::decisionCases())
            ->map(fn ($item, $key) => $item->value);
    }

    public function rules(): array
    {
        return [
            'decision_note' => 'required',
            'status' => ['required', Rule::in($this->allowedStatuses())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->user()->minecraftAccount()->exists()) {
                $validator->errors()->add(
                    'error',
                    'You must have a linked Minecraft account.'
                );
            }
        });
    }
}
