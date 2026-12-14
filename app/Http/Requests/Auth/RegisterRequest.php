<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            // Only the package slug is accepted; price, currency and interval always come from the database.
            'plan' => [
                'nullable',
                'string',
                'max:100',
                Rule::exists('subscription_packages', 'slug')->where('is_active', true),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter your full name.',
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'An account with this email address already exists.',
            'password.required' => 'Choose a password.',
            'password.confirmed' => 'The password confirmation does not match.',
            'password.min' => 'Use at least 8 characters for your password.',
            'plan.exists' => 'The selected package is no longer available. Please choose a package again.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }

        // Non-string input (e.g. plan[]=x) is left untouched so the 'string' rule rejects it.
        if (is_string($this->input('plan'))) {
            $plan = trim($this->input('plan'));
            $this->merge(['plan' => $plan === '' ? null : $plan]);
        }

        if ($this->has('email')) {
            $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
        }
    }
}
