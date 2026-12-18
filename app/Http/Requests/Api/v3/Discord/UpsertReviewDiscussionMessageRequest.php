<?php

namespace App\Http\Requests\Api\v3\Discord;

use App\Core\Domains\Discord\DiscordSnowflake;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class UpsertReviewDiscussionMessageRequest extends FormRequest
{
    private const MAX_EMBEDS_JSON_BYTES = 65536;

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
            'author' => ['required', 'array'],
            'author.discord_user_id' => ['required', 'string', 'regex:'.DiscordSnowflake::VALIDATION_PATTERN],
            'author.username' => ['required', 'string', 'max:100'],
            'author.display_name' => ['nullable', 'string', 'max:100'],
            'author.avatar_url' => ['nullable', 'url:https', 'max:2048'],
            'author.is_bot' => ['required', 'boolean'],
            'content' => ['nullable', 'string', 'max:4000'],
            'created_at' => ['required', 'date'],
            'edited_at' => ['nullable', 'date'],
            'attachments' => ['present', 'array', 'max:25'],
            'attachments.*' => ['array'],
            'attachments.*.id' => ['required', 'string', 'regex:'.DiscordSnowflake::VALIDATION_PATTERN],
            'attachments.*.filename' => ['required', 'string', 'max:255'],
            'attachments.*.url' => ['required', 'url:https', 'max:2048'],
            'attachments.*.content_type' => ['nullable', 'string', 'max:255'],
            'attachments.*.size' => ['nullable', 'integer', 'min:0'],
            'embeds' => ['present', 'array', 'max:10'],
            'embeds.*' => ['array'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $embeds = $this->input('embeds');

                if (is_array($embeds) && strlen((string) json_encode($embeds)) > self::MAX_EMBEDS_JSON_BYTES) {
                    $validator->errors()->add('embeds', 'The embeds payload is too large.');
                }
            },
        ];
    }
}
