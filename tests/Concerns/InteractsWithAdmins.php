<?php

namespace Tests\Concerns;

use App\Models\Role;
use App\Models\User;

trait InteractsWithAdmins
{
    /**
     * Create an administrator account for feature tests.
     *
     * Existing administrators are backfilled with the protected super-admin
     * role, so this helper mirrors that production state by default.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function adminUser(array $attributes = []): User
    {
        $user = $this->plainAdminUser($attributes);

        $this->assignSuperAdministratorRole($user);

        return $user;
    }

    /**
     * Create an administrator account without any RBAC role assignment.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function plainAdminUser(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);

        $user->forceFill(['is_admin' => true, 'usertype' => 'Administrator'])->save();

        return $user;
    }

    protected function assignSuperAdministratorRole(User $user): void
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => Role::SUPER_ADMIN_SLUG],
            [
                'name' => 'Super Administrator',
                'description' => 'Protected role with unrestricted administrative access.',
                'is_system' => true,
                'sort_order' => 0,
            ]
        );

        $user->roles()->syncWithoutDetaching([
            $role->getKey() => ['assigned_at' => now()],
        ]);

        $user->forgetPermissionCache();
    }
}
