<?php

namespace App\Http\Requests\Api\v3\Discord;

use App\Core\Domains\Discord\DiscordSnowflake;
use App\Models\BuilderRankApplication;
use App\Models\ReviewDiscussion;
use App\Models\StaffApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreReviewDiscussionAssociationRequest extends FormRequest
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
            'discussable_type' => ['required', 'string', Rule::in([
                (new BuilderRankApplication)->getMorphClass(),
                (new StaffApplication)->getMorphClass(),
            ])],
            'discussable_id' => ['required', 'integer', 'min:1'],
            'purpose' => ['required', 'string', Rule::in([ReviewDiscussion::PURPOSE_REVIEW])],
            'guild_id' => ['required', 'string', 'regex:'.DiscordSnowflake::VALIDATION_PATTERN],
            'parent_channel_id' => ['required', 'string', 'regex:'.DiscordSnowflake::VALIDATION_PATTERN],
            'thread_id' => ['required', 'string', 'regex:'.DiscordSnowflake::VALIDATION_PATTERN],
            'starter_message_id' => ['required', 'string', 'regex:'.DiscordSnowflake::VALIDATION_PATTERN],
        ];
    }
}
