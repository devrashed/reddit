<?php

namespace App\Http\Requests\Admin;

use App\Services\Reddit\CommentCollectionSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'provider' => ['required', 'in:openai_compatible'],
            'api_type' => ['required', 'in:chat_completions'],
            'base_url' => ['required', 'string', 'max:255', 'url:http,https'],
            'api_key' => ['nullable', 'string', 'max:2000'],
            'model_ids' => ['required', 'string', 'max:150'],
            'deepseek_timeout' => ['required', 'integer', 'between:10,180'],
            'ai_comments_limit' => ['required', 'integer', 'between:0,100'],
            'ai_content_limit' => ['required', 'integer', 'between:2000,60000'],
            'qualification_min_upvotes' => ['required', 'integer', 'min:0'],
            'qualification_min_comments' => ['required', 'integer', 'min:0'],
            'comments_auto_enabled' => ['required', 'boolean'],
            'comments_check_interval_minutes' => [
                'required',
                'integer',
                Rule::in(array_keys(CommentCollectionSettings::INTERVAL_OPTIONS)),
            ],
            'comments_wait_minutes' => [
                'required',
                'integer',
                Rule::in(array_keys(CommentCollectionSettings::WAIT_OPTIONS)),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'qualification_min_upvotes.integer' => 'Minimum upvotes must be a whole number.',
            'qualification_min_upvotes.min' => 'Minimum upvotes must be zero or greater.',
            'qualification_min_comments.integer' => 'Minimum comments must be a whole number.',
            'qualification_min_comments.min' => 'Minimum comments must be zero or greater.',
            'comments_check_interval_minutes.in' => 'Choose a supported scheduler interval.',
            'comments_wait_minutes.in' => 'Choose a supported comments collection waiting time.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'qualification_min_upvotes' => 'minimum upvotes',
            'qualification_min_comments' => 'minimum comments',
            'comments_auto_enabled' => 'automatic comments collection',
            'comments_check_interval_minutes' => 'scheduler check interval',
            'comments_wait_minutes' => 'comments collection waiting time',
        ];
    }
}
