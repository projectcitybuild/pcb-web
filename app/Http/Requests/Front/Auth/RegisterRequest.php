<?php

namespace App\Http\Requests\Front\Auth;

use App\Core\Rules\DiscourseUsernameRule;
use App\Domains\AccountDeletion\Rules\NotAwaitingDeletion;
use App\Domains\Captcha\Rules\CaptchaRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class RegisterRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(CaptchaRule $captchaRule): array
    {
        return [
            'email' => ['bail', 'required', 'email', 'ascii', 'unique:accounts,email', new NotAwaitingDeletion],
            'username' => ['required', 'unique:accounts,username', new DiscourseUsernameRule],
            'password' => ['required', Password::defaults()],
            'captcha-response' => ['required', $captchaRule],
            'terms' => 'accepted',
        ];
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }
}
