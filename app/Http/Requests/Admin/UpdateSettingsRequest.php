<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.update') === true;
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
            'ai_content_limit' => ['required', 'integer', 'between:2000,60000'],
            'qualification_min_upvotes' => ['required', 'integer', 'min:0'],
            'qualification_min_comments' => ['required', 'integer', 'min:0'],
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
        ];
    }
}
