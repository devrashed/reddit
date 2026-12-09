<?php

namespace App\Http\Requests\Admin;

use App\Enums\SubscriptionBillingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubscriptionPackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('packages.manage') === true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'billing_type' => ['required', Rule::in(array_column(SubscriptionBillingType::cases(), 'value'))],
            'duration_days' => ['nullable', 'integer', 'min:1', 'required_if:billing_type,monthly'],
            'features' => ['nullable', 'array', 'max:20'],
            'features.*' => ['required', 'string', 'max:255'],
            'is_featured' => ['required', 'boolean'],
            'badge' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];

        if (! $this->route('package')) {
            $rules['slug'] = [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('subscription_packages', 'slug'),
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.required' => 'Enter a package slug.',
            'slug.regex' => 'The slug may contain lowercase letters, numbers, and hyphens only.',
            'slug.unique' => 'A package with this slug already exists.',
            'price.numeric' => 'Enter a valid price.',
            'price.min' => 'The price must be zero or greater.',
            'duration_days.required_if' => 'Monthly packages require a duration in days.',
            'duration_days.min' => 'The duration must be at least 1 day.',
            'features.max' => 'A package may have at most 20 features.',
            'features.*.max' => 'Each feature may not be longer than 255 characters.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => trim((string) $this->input('name'))]);
        }

        if ($this->has('description')) {
            $description = trim((string) $this->input('description'));
            $this->merge(['description' => $description === '' ? null : $description]);
        }

        if ($this->has('badge')) {
            $badge = trim((string) $this->input('badge'));
            $this->merge(['badge' => $badge === '' ? null : $badge]);
        }

        if (! $this->route('package')) {
            $slug = trim((string) $this->input('slug'));
            $slug = $slug === ''
                ? Str::slug((string) $this->input('name'))
                : Str::slug($slug);

            $this->merge(['slug' => $slug]);
        }

        if ($this->input('billing_type') === SubscriptionBillingType::OneTime->value) {
            $this->merge(['duration_days' => null]);
        }

        if ($this->has('features') && is_array($this->input('features'))) {
            $features = [];

            foreach ($this->input('features') as $feature) {
                if ($feature === null) {
                    continue;
                }

                if (is_string($feature)) {
                    $feature = trim($feature);

                    if ($feature === '' || in_array($feature, $features, true)) {
                        continue;
                    }
                }

                $features[] = $feature;
            }

            $this->merge(['features' => $features]);
        }
    }
}
