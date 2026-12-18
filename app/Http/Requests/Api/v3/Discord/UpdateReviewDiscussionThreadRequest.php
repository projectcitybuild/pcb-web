<?php

namespace App\Http\Requests\Api\v3\Discord;

use App\Core\Domains\Discord\DiscordSnowflake;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateReviewDiscussionThreadRequest extends FormRequest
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
            'guild_id' => ['required', 'string', 'regex:'.DiscordSnowflake::VALIDATION_PATTERN],
            'parent_channel_id' => ['required', 'string', 'regex:'.DiscordSnowflake::VALIDATION_PATTERN],
            'status' => ['required', Rule::in(['active', 'archived', 'deleted'])],
        ];
    }
}
