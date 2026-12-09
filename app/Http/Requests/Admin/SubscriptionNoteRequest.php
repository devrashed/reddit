<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SubscriptionNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $routeName = (string) $this->route()?->getName();

        $permission = str_ends_with($routeName, '.reject')
            ? 'subscriptions.reject'
            : 'subscriptions.cancel';

        return $this->user()?->can($permission) === true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'admin_note.max' => 'The admin note may not be longer than 2000 characters.',
        ];
    }
}
