<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RbacSeeder extends Seeder
{
    /**
     * Seed permissions, system roles, and backfill existing administrators.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $permissionIds = $this->seedPermissions();

            $superAdmin = Role::query()->updateOrCreate(
                ['slug' => Role::SUPER_ADMIN_SLUG],
                [
                    'name' => 'Super Administrator',
                    'description' => 'Protected role with unrestricted administrative access.',
                    'is_system' => true,
                    'sort_order' => 0,
                ]
            );

            $systemAdmin = Role::query()->updateOrCreate(
                ['slug' => Role::SYSTEM_ADMIN_SLUG],
                [
                    'name' => 'System Administrator',
                    'description' => 'Protected operational role with explicitly approved system permissions.',
                    'is_system' => true,
                    'sort_order' => 1,
                ]
            );

            $superAdmin->permissions()->sync($permissionIds);

            $systemAdminPermissionIds = Permission::query()
                ->whereIn('slug', config('rbac.system_admin_permissions', []))
                ->pluck('id')
                ->all();

            $systemAdmin->permissions()->sync($systemAdminPermissionIds);

            $this->backfillAdministrators($superAdmin);
        });
    }

    /**
     * @return list<int>
     */
    private function seedPermissions(): array
    {
        $permissionIds = [];

        foreach (config('rbac.permissions', []) as $slug => $metadata) {
            $permission = Permission::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $metadata['name'],
                    'module' => $metadata['module'],
                    'description' => $metadata['description'] ?? null,
                ]
            );

            $permissionIds[] = $permission->getKey();
        }

        return $permissionIds;
    }

    private function backfillAdministrators(Role $superAdmin): void
    {
        User::query()
            ->where('usertype', 'Administrator')
            ->select('id')
            ->chunkById(500, function ($users) use ($superAdmin): void {
                $rows = $users->map(fn (User $user): array => [
                    'user_id' => $user->getKey(),
                    'role_id' => $superAdmin->getKey(),
                    'assigned_by' => null,
                    'assigned_at' => now(),
                ])->all();

                DB::table('role_user')->insertOrIgnore($rows);
            });
    }
}
