<?php

namespace App\Http\Requests\Admin\Manage;

use App\Domains\Permissions\AuthorizesPermissions;
use App\Domains\Permissions\WebManagePermission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base for admin create/edit requests, so controller permission checks also guard precognitive validation.
 */
abstract class ManageFormRequest extends FormRequest
{
    use AuthorizesPermissions;

    abstract protected function permission(): WebManagePermission;

    public function authorize(): bool
    {
        return $this->can($this->permission());
    }
}
