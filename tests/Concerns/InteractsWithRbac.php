<?php

namespace Tests\Concerns;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Str;

trait InteractsWithRbac
{
    use InteractsWithAdmins;

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function systemAdministrator(array $attributes = []): User
    {
        $administrator = $this->plainAdminUser($attributes);
        $role = Role::query()->where('slug', Role::SYSTEM_ADMIN_SLUG)->firstOrFail();

        $administrator->roles()->attach($role, ['assigned_at' => now()]);
        $administrator->forgetPermissionCache();

        return $administrator;
    }

    /**
     * @param  list<string>  $permissions
     */
    protected function customRole(array $permissions, ?string $name = null): Role
    {
        $role = Role::query()->create([
            'name' => $name ?? 'Role '.Str::upper(Str::random(6)),
            'slug' => 'test-role-'.Str::lower(Str::random(10)),
            'description' => null,
            'is_system' => false,
            'sort_order' => 100,
        ]);

        $role->permissions()->sync(
            Permission::query()->whereIn('slug', $permissions)->pluck('id')->all()
        );

        return $role;
    }

    /**
     * @param  list<string>  $permissions
     * @param  array<string, mixed>  $attributes
     */
    protected function administratorWithPermissions(array $permissions, array $attributes = []): User
    {
        $administrator = $this->plainAdminUser($attributes);
        $role = $this->customRole($permissions);

        $administrator->roles()->attach($role, ['assigned_at' => now()]);
        $administrator->forgetPermissionCache();

        return $administrator;
    }
}
