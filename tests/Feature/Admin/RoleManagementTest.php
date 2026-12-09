<?php

namespace Tests\Feature\Admin;

use App\Models\AdminAuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guests_members_and_system_administrators_cannot_view_roles(): void
    {
        $this->get(route('admin.roles.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.roles.index'))
            ->assertForbidden();

        $this->actingAs($this->systemAdministrator())
            ->get(route('admin.roles.index'))
            ->assertForbidden();
    }

    public function test_roles_view_permission_cannot_create_update_or_delete(): void
    {
        $viewer = $this->administratorWithPermissions(['roles.view']);
        $role = $this->customRole(['posts.view']);

        $this->actingAs($viewer)->get(route('admin.roles.index'))->assertOk();
        $this->actingAs($viewer)->get(route('admin.roles.create'))->assertForbidden();
        $this->actingAs($viewer)->post(route('admin.roles.store'), $this->rolePayload())->assertForbidden();
        $this->actingAs($viewer)->put(route('admin.roles.update', $role), $this->rolePayload(['slug' => $role->slug]))->assertForbidden();
        $this->actingAs($viewer)->delete(route('admin.roles.destroy', $role))->assertForbidden();
    }

    public function test_super_administrator_can_create_a_custom_role_with_permissions(): void
    {
        $actor = $this->adminUser();

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), $this->rolePayload([
                'name' => 'Research Analyst',
                'slug' => 'research-analyst',
                'description' => 'Reads research data.',
                'permissions' => ['posts.view', 'posts.analyze', 'pain_points.view'],
            ]))
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('success', 'Role created successfully.');

        $role = Role::query()->where('slug', 'research-analyst')->firstOrFail();

        $this->assertFalse($role->is_system);
        $this->assertSame('Reads research data.', $role->description);
        $this->assertSame(
            ['pain_points.view', 'posts.analyze', 'posts.view'],
            $role->permissions()->pluck('slug')->sort()->values()->all()
        );

        $log = AdminAuditLog::query()->where('action', 'role.created')->latest('id')->firstOrFail();

        $this->assertTrue($log->actor->is($actor));
        $this->assertSame($role->getKey(), $log->subject_id);
        $this->assertSame(Role::class, $log->subject_type);
        $this->assertSame('research-analyst', $log->metadata['slug']);
        $this->assertEqualsCanonicalizing(
            ['posts.view', 'posts.analyze', 'pain_points.view'],
            $log->metadata['permissions']
        );
    }

    public function test_role_creation_validates_reserved_slugs_duplicates_and_unknown_permissions(): void
    {
        $actor = $this->adminUser();
        $this->customRole(['posts.view'], 'Existing Role')->update(['slug' => 'existing-role']);

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), $this->rolePayload(['name' => '', 'slug' => '']))
            ->assertSessionHasErrors(['name', 'slug']);

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), $this->rolePayload(['slug' => 'existing-role']))
            ->assertSessionHasErrors('slug');

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), $this->rolePayload(['slug' => Role::SUPER_ADMIN_SLUG]))
            ->assertSessionHasErrors('slug');

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), $this->rolePayload(['permissions' => ['posts.view', 'posts.hack']]))
            ->assertSessionHasErrors('permissions.1');

        $this->assertSame(1, Role::query()->where('slug', 'existing-role')->count());
    }

    public function test_role_creation_ignores_mass_assignment_of_system_fields(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.roles.store'), $this->rolePayload([
                'slug' => 'mass-assigned-role',
                'is_system' => 1,
                'sort_order' => 0,
                'id' => 9999,
            ]))
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::query()->where('slug', 'mass-assigned-role')->firstOrFail();

        $this->assertFalse($role->is_system);
        $this->assertNotSame(0, $role->sort_order);
        $this->assertNotSame(9999, $role->getKey());
    }

    public function test_super_administrator_can_grant_protected_permissions(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.roles.store'), $this->rolePayload([
                'slug' => 'protected-role',
                'permissions' => [
                    'admins.manage',
                    'roles.manage',
                    'settings.reveal_api_key',
                    'account_deletions.execute',
                ],
            ]))
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::query()->where('slug', 'protected-role')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            ['admins.manage', 'roles.manage', 'settings.reveal_api_key', 'account_deletions.execute'],
            $role->permissions()->pluck('slug')->all()
        );
    }

    public function test_delegated_role_manager_cannot_grant_protected_permissions(): void
    {
        $actor = $this->administratorWithPermissions(['roles.view', 'roles.manage']);

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), $this->rolePayload([
                'slug' => 'escalated-role',
                'permissions' => ['posts.view', 'admins.manage'],
            ]))
            ->assertForbidden();

        $this->assertDatabaseMissing('roles', ['slug' => 'escalated-role']);
    }

    public function test_delegated_role_manager_can_manage_ordinary_custom_roles(): void
    {
        $actor = $this->administratorWithPermissions([
            'roles.view',
            'roles.manage',
            'posts.view',
            'pain_points.view',
        ]);

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), $this->rolePayload([
                'slug' => 'ordinary-role',
                'permissions' => ['posts.view'],
            ]))
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::query()->where('slug', 'ordinary-role')->firstOrFail();

        $this->actingAs($actor)
            ->put(route('admin.roles.update', $role), $this->rolePayload([
                'name' => 'Ordinary Role Updated',
                'slug' => 'ordinary-role',
                'permissions' => ['posts.view', 'pain_points.view'],
            ]))
            ->assertRedirect(route('admin.roles.index'));

        $this->assertEqualsCanonicalizing(
            ['posts.view', 'pain_points.view'],
            $role->fresh()->permissions()->pluck('slug')->all()
        );

        $this->actingAs($actor)
            ->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index'));

        $this->assertDatabaseMissing('roles', ['id' => $role->getKey()]);
    }

    public function test_delegated_role_manager_cannot_grant_permissions_outside_their_own_authority(): void
    {
        $actor = $this->administratorWithPermissions(['roles.view', 'roles.manage', 'dashboard.view']);

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), $this->rolePayload([
                'slug' => 'outside-authority-role',
                'permissions' => ['posts.view'],
            ]))
            ->assertForbidden();

        $this->assertDatabaseMissing('roles', ['slug' => 'outside-authority-role']);

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), $this->rolePayload([
                'slug' => 'inside-authority-role',
                'permissions' => ['dashboard.view'],
            ]))
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::query()->where('slug', 'inside-authority-role')->firstOrFail();

        $this->actingAs($actor)
            ->put(route('admin.roles.update', $role), $this->rolePayload([
                'name' => 'Inside Authority Role',
                'slug' => 'inside-authority-role',
                'permissions' => ['dashboard.view', 'posts.view'],
            ]))
            ->assertForbidden();

        $this->assertSame(
            ['dashboard.view'],
            $role->fresh()->permissions()->pluck('slug')->all()
        );
    }

    public function test_delegated_role_manager_authority_uses_the_union_of_multiple_roles(): void
    {
        $actor = $this->administratorWithPermissions(['roles.view', 'roles.manage', 'dashboard.view']);
        $secondRole = $this->customRole(['posts.view'], 'Second Authority Role');

        $actor->roles()->attach($secondRole, ['assigned_at' => now()]);
        $actor->forgetPermissionCache();

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), $this->rolePayload([
                'slug' => 'union-authority-role',
                'permissions' => ['dashboard.view', 'posts.view'],
            ]))
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::query()->where('slug', 'union-authority-role')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'posts.view'],
            $role->permissions()->pluck('slug')->all()
        );
    }

    public function test_delegated_role_manager_cannot_grant_a_protected_permission_even_when_they_hold_it(): void
    {
        $actor = $this->administratorWithPermissions([
            'roles.view',
            'roles.manage',
            'admins.manage',
            'posts.view',
        ]);

        $this->actingAs($actor)
            ->post(route('admin.roles.store'), $this->rolePayload([
                'slug' => 'protected-escalation-role',
                'permissions' => ['posts.view', 'admins.manage'],
            ]))
            ->assertForbidden();

        $this->assertDatabaseMissing('roles', ['slug' => 'protected-escalation-role']);
    }

    public function test_delegated_role_manager_cannot_edit_or_delete_a_protected_role(): void
    {
        $actor = $this->administratorWithPermissions(['roles.view', 'roles.manage']);
        $protectedRole = $this->customRole(['posts.view', 'admins.manage']);

        $this->actingAs($actor)
            ->get(route('admin.roles.edit', $protectedRole))
            ->assertOk()
            ->assertSee('Read-only role')
            ->assertDontSee('Save changes');

        $this->actingAs($actor)
            ->put(route('admin.roles.update', $protectedRole), $this->rolePayload([
                'name' => $protectedRole->name,
                'slug' => $protectedRole->slug,
            ]))
            ->assertForbidden();

        $this->actingAs($actor)
            ->delete(route('admin.roles.destroy', $protectedRole))
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $protectedRole->getKey()]);
    }

    public function test_ordinary_role_update_syncs_permissions_and_writes_an_audit_log(): void
    {
        $actor = $this->adminUser();
        $role = $this->customRole(['posts.view'], 'Original Role');
        $role->update(['slug' => 'original-role']);

        $this->actingAs($actor)
            ->put(route('admin.roles.update', $role), $this->rolePayload([
                'name' => 'Renamed Role',
                'slug' => 'renamed-role',
                'description' => 'Updated description.',
                'permissions' => ['posts.view', 'posts.analyze', 'subreddits.view'],
                'is_system' => 1,
                'sort_order' => 0,
            ]))
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('success', 'Role updated successfully.');

        $role->refresh();

        $this->assertFalse($role->is_system);
        $this->assertNotSame(0, $role->sort_order);
        $this->assertSame('Renamed Role', $role->name);
        $this->assertSame('renamed-role', $role->slug);
        $this->assertSame('Updated description.', $role->description);
        $this->assertEqualsCanonicalizing(
            ['posts.view', 'posts.analyze', 'subreddits.view'],
            $role->permissions()->pluck('slug')->all()
        );

        $log = AdminAuditLog::query()->where('action', 'role.updated')->latest('id')->firstOrFail();

        $this->assertSame($role->getKey(), $log->subject_id);
        $this->assertSame(['posts.view'], $log->metadata['permissions']['before']);
        $this->assertEqualsCanonicalizing(
            ['posts.view', 'posts.analyze', 'subreddits.view'],
            $log->metadata['permissions']['after']
        );
    }

    public function test_role_update_validates_duplicate_slugs_and_unknown_permissions(): void
    {
        $actor = $this->adminUser();
        $first = $this->customRole(['posts.view'], 'First Role');
        $first->update(['slug' => 'first-role']);
        $second = $this->customRole(['posts.view'], 'Second Role');
        $second->update(['slug' => 'second-role']);

        $this->actingAs($actor)
            ->put(route('admin.roles.update', $second), $this->rolePayload([
                'name' => 'Second Role',
                'slug' => 'first-role',
            ]))
            ->assertSessionHasErrors('slug');

        $this->actingAs($actor)
            ->put(route('admin.roles.update', $second), $this->rolePayload([
                'name' => 'Second Role',
                'slug' => 'second-role',
                'permissions' => ['posts.hack'],
            ]))
            ->assertSessionHasErrors('permissions.0');

        $this->assertSame('second-role', $second->fresh()->slug);
    }

    public function test_system_roles_are_protected_and_read_only(): void
    {
        $actor = $this->adminUser();
        $superRole = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail();
        $permissionCount = $superRole->permissions()->count();

        $this->actingAs($actor)
            ->get(route('admin.roles.edit', $superRole))
            ->assertOk()
            ->assertSee('Protected system role')
            ->assertDontSee('Save changes');

        $this->actingAs($actor)
            ->put(route('admin.roles.update', $superRole), $this->rolePayload([
                'name' => 'Mutated Super Role',
                'slug' => Role::SUPER_ADMIN_SLUG,
            ]))
            ->assertForbidden();

        $this->actingAs($actor)
            ->delete(route('admin.roles.destroy', $superRole))
            ->assertForbidden();

        $this->assertSame($permissionCount, $superRole->fresh()->permissions()->count());
        $this->assertSame(Role::SUPER_ADMIN_SLUG, $superRole->fresh()->slug);
        $this->assertTrue($superRole->fresh()->is_system);
    }

    public function test_delegated_role_manager_cannot_modify_a_system_role(): void
    {
        $actor = $this->administratorWithPermissions(['roles.view', 'roles.manage']);
        $systemRole = Role::query()->where('slug', Role::SYSTEM_ADMIN_SLUG)->firstOrFail();

        $this->actingAs($actor)
            ->get(route('admin.roles.edit', $systemRole))
            ->assertOk()
            ->assertSee('Protected system role')
            ->assertDontSee('Save changes');

        $this->actingAs($actor)
            ->put(route('admin.roles.update', $systemRole), $this->rolePayload([
                'name' => 'Changed System Role',
                'slug' => $systemRole->slug,
            ]))
            ->assertForbidden();

        $this->actingAs($actor)
            ->delete(route('admin.roles.destroy', $systemRole))
            ->assertForbidden();

        $this->assertSame(Role::SYSTEM_ADMIN_SLUG, $systemRole->fresh()->slug);
        $this->assertTrue($systemRole->fresh()->is_system);
    }

    public function test_custom_role_deletion_removes_assignments_and_audits(): void
    {
        $actor = $this->adminUser();
        $role = $this->customRole(['posts.view'], 'Deletable Role');
        $assigned = $this->administratorWithPermissions([]);
        $assigned->roles()->attach($role, ['assigned_at' => now()]);

        $this->actingAs($actor)
            ->delete(route('admin.roles.destroy', $role))
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas('success', 'Role deleted successfully.');

        $this->assertDatabaseMissing('roles', ['id' => $role->getKey()]);
        $this->assertDatabaseMissing('role_user', ['role_id' => $role->getKey()]);

        $log = AdminAuditLog::query()->where('action', 'role.deleted')->latest('id')->firstOrFail();

        $this->assertSame($role->getKey(), $log->subject_id);
        $this->assertSame($role->slug, $log->metadata['slug']);
    }

    public function test_role_index_search_filters_by_name_and_slug(): void
    {
        $actor = $this->adminUser();
        $this->customRole(['posts.view'], 'Searchable Role')->update(['slug' => 'searchable-role']);
        $this->customRole(['posts.view'], 'Other Role')->update(['slug' => 'other-role']);

        $this->actingAs($actor)
            ->get(route('admin.roles.index', ['search' => 'searchable']))
            ->assertOk()
            ->assertSee('Searchable Role')
            ->assertDontSee('Other Role');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function rolePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test Role',
            'slug' => 'test-role',
            'description' => null,
            'permissions' => [],
        ], $overrides);
    }
}
