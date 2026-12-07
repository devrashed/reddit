<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RequestEmailChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isAdministrator();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $id = $this->user()?->getKey();

        return [
            'current_password' => ['required', 'string', 'current_password'],
            'new_email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('users', 'pending_email')->ignore($id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Enter your current password.',
            'current_password.current_password' => 'The current password is incorrect.',
            'new_email.required' => 'Enter the new email address.',
            'new_email.email' => 'Enter a valid email address.',
            'new_email.unique' => 'This email address cannot be used. Choose a different one.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('new_email')) {
            $this->merge(['new_email' => Str::lower(trim((string) $this->input('new_email')))]);
        }
    }
}
