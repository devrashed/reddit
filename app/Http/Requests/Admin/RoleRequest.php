<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $role = $this->route('role');

        if ($role instanceof Role && $role->isSystemRole()) {
            return false;
        }

        return $this->user()?->can('roles.manage') === true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $role = $this->route('role');
        $roleId = $role instanceof Role ? $role->getKey() : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('roles', 'slug')->ignore($roleId),
                Rule::notIn(config('rbac.protected_role_slugs', [])),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [
                'string',
                'distinct',
                Rule::in(array_keys(config('rbac.permissions', []))),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.regex' => 'The slug may contain lowercase letters, numbers, and hyphens only.',
            'slug.unique' => 'A role with this slug already exists.',
            'slug.not_in' => 'This slug is reserved for a protected system role.',
            'permissions.*.in' => 'One of the selected permissions is not recognized.',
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

        $slug = trim((string) $this->input('slug'));
        $slug = $slug === ''
            ? Str::slug((string) $this->input('name'))
            : Str::slug($slug);

        $this->merge(['slug' => $slug]);

        if ($this->has('permissions') && is_array($this->input('permissions'))) {
            $permissions = array_values(array_unique(array_filter(
                $this->input('permissions'),
                fn (mixed $permission): bool => is_string($permission) && $permission !== ''
            )));

            $this->merge(['permissions' => $permissions]);
        }
    }
}
