<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ActivateSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('subscriptions.approve') === true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'activation_date' => ['nullable', 'date'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'payment_confirmed' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'activation_date.date' => 'Enter a valid activation date.',
            'payment_confirmed.accepted' => 'Confirm that payment or access approval was verified outside the application.',
            'admin_note.max' => 'The admin note may not be longer than 2000 characters.',
        ];
    }
}
