<?php

namespace Tests\Feature\Admin;

use App\Models\AdminAuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class RbacFoundationTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_all_rbac_tables_exist(): void
    {
        foreach (['roles', 'permissions', 'permission_role', 'role_user', 'admin_audit_logs'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Expected table [{$table}] to exist.");
        }
    }

    public function test_permission_registry_seeds_all_permissions_without_duplicates(): void
    {
        $this->seed(RbacSeeder::class);

        $expected = array_keys(config('rbac.permissions'));

        $this->assertCount(35, $expected);
        $this->assertSame(count($expected), Permission::query()->count());
        $this->assertSame(count($expected), Permission::query()->distinct()->count('slug'));

        $actual = Permission::query()->pluck('slug')->sort()->values()->all();
        sort($expected);

        $this->assertSame($expected, $actual);
    }

    public function test_system_roles_exist_with_exact_permission_sets(): void
    {
        $this->seed(RbacSeeder::class);

        $superAdmin = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail();
        $systemAdmin = Role::query()->where('slug', Role::SYSTEM_ADMIN_SLUG)->firstOrFail();

        $this->assertSame('Super Administrator', $superAdmin->name);
        $this->assertTrue($superAdmin->is_system);
        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertSame(35, $superAdmin->permissions()->count());

        $this->assertSame('System Administrator', $systemAdmin->name);
        $this->assertTrue($systemAdmin->is_system);
        $this->assertFalse($systemAdmin->isSuperAdmin());

        $systemPermissions = $systemAdmin->permissions()->pluck('slug')->sort()->values()->all();
        $expectedSystemPermissions = collect(config('rbac.system_admin_permissions'))->sort()->values()->all();

        $this->assertSame($expectedSystemPermissions, $systemPermissions);
        $this->assertCount(14, $systemPermissions);
        $this->assertNotContains('admins.manage', $systemPermissions);
        $this->assertNotContains('roles.manage', $systemPermissions);
        $this->assertNotContains('settings.reveal_api_key', $systemPermissions);
        $this->assertNotContains('account_deletions.execute', $systemPermissions);
        $this->assertNotContains('subscriptions.view', $systemPermissions);
        $this->assertNotContains('packages.view', $systemPermissions);
    }

    public function test_custom_roles_cannot_obtain_super_admin_identity(): void
    {
        $this->seed(RbacSeeder::class);

        $custom = Role::query()->create([
            'name' => 'Super Administrator',
            'slug' => 'custom-super',
            'is_system' => false,
            'sort_order' => 10,
        ]);

        $this->assertFalse($custom->isSuperAdmin());
        $this->assertFalse($custom->isSystemRole());

        $this->expectException(QueryException::class);

        Role::query()->create([
            'name' => 'Impostor',
            'slug' => Role::SUPER_ADMIN_SLUG,
            'is_system' => false,
            'sort_order' => 11,
        ]);
    }

    public function test_role_permission_and_user_relationships_work(): void
    {
        $role = Role::query()->create([
            'name' => 'Custom Role',
            'slug' => 'custom-role',
            'is_system' => false,
            'sort_order' => 2,
        ]);

        $permission = Permission::query()->create([
            'name' => 'Custom permission',
            'slug' => 'custom.permission',
            'module' => 'Custom',
        ]);

        $assigner = User::factory()->create();
        $user = User::factory()->create();

        $role->permissions()->attach($permission);
        $user->roles()->attach($role, [
            'assigned_by' => $assigner->getKey(),
            'assigned_at' => now(),
        ]);

        $this->assertTrue($role->permissions()->whereKey($permission->getKey())->exists());
        $this->assertTrue($permission->roles()->whereKey($role->getKey())->exists());
        $this->assertTrue($role->users()->whereKey($user->getKey())->exists());

        $assignedRole = $user->roles()->whereKey($role->getKey())->firstOrFail();

        $this->assertSame($assigner->getKey(), $assignedRole->pivot->assigned_by);
        $this->assertNotNull($assignedRole->pivot->assigned_at);
    }

    public function test_role_user_unique_constraint_prevents_duplicate_assignments(): void
    {
        $role = Role::query()->create(['name' => 'Duplicate Test', 'slug' => 'duplicate-test', 'is_system' => false]);
        $user = User::factory()->create();

        $user->roles()->attach($role);

        $this->expectException(QueryException::class);

        $user->roles()->attach($role);
    }

    public function test_permission_role_unique_constraint_prevents_duplicate_assignments(): void
    {
        $role = Role::query()->create(['name' => 'Permission Test', 'slug' => 'permission-test', 'is_system' => false]);
        $permission = Permission::query()->create(['name' => 'Test permission', 'slug' => 'test.permission', 'module' => 'Test']);

        $role->permissions()->attach($permission);

        $this->expectException(QueryException::class);

        $role->permissions()->attach($permission);
    }

    public function test_pivot_rows_cascade_when_roles_and_permissions_are_deleted(): void
    {
        $role = Role::query()->create(['name' => 'Cascade Role', 'slug' => 'cascade-role', 'is_system' => false]);
        $permission = Permission::query()->create(['name' => 'Cascade permission', 'slug' => 'cascade.permission', 'module' => 'Cascade']);
        $user = User::factory()->create();

        $role->permissions()->attach($permission);
        $user->roles()->attach($role);

        $role->delete();

        $this->assertSame(0, DB::table('role_user')->where('role_id', $role->getKey())->count());
        $this->assertSame(0, DB::table('permission_role')->where('role_id', $role->getKey())->count());

        $otherRole = Role::query()->create(['name' => 'Cascade Permission Role', 'slug' => 'cascade-permission-role', 'is_system' => false]);
        $otherRole->permissions()->attach($permission);
        $permission->delete();

        $this->assertSame(0, DB::table('permission_role')->where('permission_id', $permission->getKey())->count());
    }

    public function test_assigned_by_is_nulled_when_the_assigning_user_is_deleted(): void
    {
        $role = Role::query()->create(['name' => 'Assignment Role', 'slug' => 'assignment-role', 'is_system' => false]);
        $assigner = User::factory()->create();
        $user = User::factory()->create();

        $user->roles()->attach($role, [
            'assigned_by' => $assigner->getKey(),
            'assigned_at' => now(),
        ]);

        $assigner->delete();

        $pivot = DB::table('role_user')->where('user_id', $user->getKey())->where('role_id', $role->getKey())->first();

        $this->assertNotNull($pivot);
        $this->assertNull($pivot->assigned_by);
    }

    public function test_existing_administrators_are_backfilled_and_members_are_not(): void
    {
        $activeAdmin = $this->plainAdminUser(['email' => 'active-admin@example.com']);
        $inactiveAdmin = $this->plainAdminUser(['email' => 'inactive-admin@example.com']);
        $inactiveAdmin->forceFill(['is_active' => false])->save();
        $member = User::factory()->create(['email' => 'member@example.com']);

        $activePassword = Hash::make('active-secret');
        $activeAdmin->forceFill(['password' => $activePassword])->save();

        $this->seed(RbacSeeder::class);

        $this->assertTrue($activeAdmin->fresh()->hasRole(Role::SUPER_ADMIN_SLUG));
        $this->assertTrue($inactiveAdmin->fresh()->hasRole(Role::SUPER_ADMIN_SLUG));
        $this->assertFalse($member->fresh()->hasRole(Role::SUPER_ADMIN_SLUG));

        $this->assertFalse($inactiveAdmin->fresh()->is_active);
        $this->assertTrue(Hash::check('active-secret', $activeAdmin->fresh()->password));
        $this->assertSame('active-admin@example.com', $activeAdmin->fresh()->email);

        $this->seed(RbacSeeder::class);

        $this->assertSame(1, DB::table('role_user')->where('user_id', $activeAdmin->getKey())->count());
        $this->assertSame(1, DB::table('role_user')->where('user_id', $inactiveAdmin->getKey())->count());
    }

    public function test_repeated_rbac_seeding_preserves_ids_and_permission_relationships(): void
    {
        $this->seed(RbacSeeder::class);

        $permissionIds = Permission::query()->orderBy('id')->pluck('id')->all();
        $roleIds = Role::query()->orderBy('id')->pluck('id')->all();
        $superAdminPermissionCount = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail()->permissions()->count();

        $this->seed(RbacSeeder::class);

        $this->assertSame($permissionIds, Permission::query()->orderBy('id')->pluck('id')->all());
        $this->assertSame($roleIds, Role::query()->orderBy('id')->pluck('id')->all());
        $this->assertSame(
            $superAdminPermissionCount,
            Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail()->permissions()->count()
        );
        $this->assertSame(35, Permission::query()->count());
    }

    public function test_admin_user_seeder_creates_a_new_admin_when_none_exists(): void
    {
        $this->configureAdminCredentials('New Admin', 'new-admin@example.com', 'SecretPassword123');

        $this->seed(AdminUserSeeder::class);

        $user = User::query()->where('email', 'new-admin@example.com')->firstOrFail();

        $this->assertSame('New Admin', $user->name);
        $this->assertSame('Administrator', $user->usertype);
        $this->assertTrue($user->is_admin);
        $this->assertTrue($user->is_active);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('SecretPassword123', $user->password));
    }

    public function test_admin_user_seeder_preserves_an_existing_admin_account(): void
    {
        $admin = $this->adminUser([
            'name' => 'Original Admin',
            'email' => 'existing-admin@example.com',
            'password' => Hash::make('OriginalPassword123'),
            'is_active' => false,
        ]);

        $this->configureAdminCredentials('Replacement Admin', 'existing-admin@example.com', 'NewPassword123');

        $this->seed(AdminUserSeeder::class);

        $admin->refresh();

        $this->assertSame('Original Admin', $admin->name);
        $this->assertTrue(Hash::check('OriginalPassword123', $admin->password));
        $this->assertFalse($admin->is_active);
        $this->assertSame('Administrator', $admin->usertype);
    }

    public function test_admin_user_seeder_does_not_promote_an_existing_member(): void
    {
        $member = User::factory()->create([
            'name' => 'Existing Member',
            'email' => 'existing-member@example.com',
            'password' => Hash::make('MemberPassword123'),
        ]);

        $this->configureAdminCredentials('Admin', 'existing-member@example.com', 'AdminPassword123');

        $this->seed(AdminUserSeeder::class);

        $member->refresh();

        $this->assertSame('Existing Member', $member->name);
        $this->assertSame('User', $member->usertype);
        $this->assertFalse($member->is_admin);
        $this->assertTrue(Hash::check('MemberPassword123', $member->password));
    }

    public function test_audit_log_model_persists_metadata_and_actor(): void
    {
        $admin = $this->adminUser();

        $log = AdminAuditLog::query()->create([
            'actor_id' => $admin->getKey(),
            'action' => 'role.assigned',
            'subject_type' => Role::class,
            'subject_id' => 1,
            'metadata' => ['role' => 'system-admin'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Audit test',
            'created_at' => now(),
        ]);

        $log->refresh();

        $this->assertIsArray($log->metadata);
        $this->assertSame(['role' => 'system-admin'], $log->metadata);
        $this->assertTrue($log->actor->is($admin));
        $this->assertNotNull($log->created_at);

        $log->update(['action' => 'tampered']);
        $log->delete();

        $this->assertDatabaseHas('admin_audit_logs', [
            'id' => $log->getKey(),
            'action' => 'role.assigned',
        ]);
    }

    public function test_existing_subscription_records_are_unchanged_by_rbac_seeding(): void
    {
        $package = SubscriptionPackage::factory()->create();
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
            'status' => 'active',
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $fields = ['id', 'user_id', 'package_id', 'status', 'starts_at', 'expires_at'];
        $before = collect($subscription->fresh()->getAttributes())->only($fields)->all();

        $this->seed(RbacSeeder::class);

        $this->assertSame($before, collect($subscription->fresh()->getAttributes())->only($fields)->all());
    }

    private function configureAdminCredentials(string $name, string $email, string $password): void
    {
        config([
            'admin.name' => $name,
            'admin.email' => $email,
            'admin.password' => $password,
        ]);
    }
}
