<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SubscriptionPackageStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('packages.status') === true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'is_active.required' => 'Choose whether the package should be active.',
            'is_active.boolean' => 'The package status is invalid.',
        ];
    }
}
