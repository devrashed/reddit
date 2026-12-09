<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportRedditJsonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('imports.run') === true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $maxCharacters = max(1, (int) config('reddit.import_max_characters', 8_000_000));

        return [
            'subreddit_id' => ['required', 'integer', Rule::exists('subreddits', 'id')],
            'json' => ['required', 'string', 'max:'.$maxCharacters],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'subreddit_id.exists' => 'Select an existing subreddit.',
            'json.required' => 'Paste the community JSON response before importing.',
            'json.max' => 'The JSON payload is too large. Paste a smaller community listing response.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'subreddit_id' => 'subreddit',
            'json' => 'Community JSON',
        ];
    }
}
