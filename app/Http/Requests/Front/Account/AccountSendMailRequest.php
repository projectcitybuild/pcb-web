<?php

namespace App\Http\Requests\Front\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountSendMailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sender_player_id' => [
                'sometimes',
                'integer',
                Rule::exists('minecraft_players', 'id')->where('account_id', $this->user()->id),
            ],
            'recipient' => ['required', 'string', 'max:16'],
            'subject' => ['required', 'string', 'max:191'],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'sender_player_id' => 'sender',
            'body' => 'message',
        ];
    }
}
