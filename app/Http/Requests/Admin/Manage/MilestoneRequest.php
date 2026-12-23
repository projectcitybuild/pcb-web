<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Milestones\Data\MilestoneType;
use App\Domains\Permissions\WebManagePermission;
use App\Models\Milestone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class MilestoneRequest extends ManageFormRequest
{
    protected function permission(): WebManagePermission
    {
        return WebManagePermission::MILESTONES_EDIT;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Milestone|null $milestone */
        $milestone = $this->route('milestone');
        // Accounts keep the milestones they reached, so what those stand for must not change
        $isLocked = $milestone !== null && $milestone->accountMilestones()->exists();
        $typeInput = $this->input('type');
        $type = is_string($typeInput) ? MilestoneType::tryFrom($typeInput) : null;

        return [
            'type' => [
                'required',
                Rule::enum(MilestoneType::class),
                ...($isLocked ? [Rule::in([$milestone->type->value])] : []),
            ],
            'threshold' => [
                'required',
                'integer',
                'min:1',
                ...($type === null ? [] : [
                    'max:'.$type->maxThreshold(),
                    Rule::unique(Milestone::tableName())->where('type', $type->value)->ignore($milestone),
                ]),
                ...($isLocked ? [Rule::in([$milestone->threshold])] : []),
            ],
            'display_name' => ['required', 'string', 'max:191'],
            'unicode_icon' => ['required', 'string', 'max:191'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.in' => 'This cannot be changed once an account has reached the milestone.',
            'threshold.in' => 'This cannot be changed once an account has reached the milestone.',
            'threshold.unique' => 'There is already a milestone of this type with this threshold.',
        ];
    }
}
