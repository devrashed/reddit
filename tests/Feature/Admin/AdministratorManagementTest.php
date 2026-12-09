<?php

namespace Tests\Feature\Admin;

use App\Models\AdminAuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class AdministratorManagementTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guests_members_and_unauthorized_administrators_cannot_access_administrator_management(): void
    {
        $this->get(route('admin.administrators.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.administrators.index'))
            ->assertForbidden();

        $this->actingAs($this->systemAdministrator())
            ->get(route('admin.administrators.index'))
            ->assertForbidden();

        $this->actingAs($this->administratorWithPermissions(['roles.manage']))
            ->get(route('admin.administrators.index'))
            ->assertForbidden();
    }

    public function test_super_administrator_can_create_an_administrator_with_roles(): void
    {
        $actor = $this->adminUser();
        $role = $this->customRole(['dashboard.view', 'posts.view'], 'Operations');

        $this->actingAs($actor)
            ->post(route('admin.administrators.store'), $this->administratorPayload([
                'name' => 'New Administrator',
                'email' => 'new-admin@example.com',
                'password' => 'SecretPassword123',
                'password_confirmation' => 'SecretPassword123',
                'roles' => [$role->getKey()],
            ]))
            ->assertRedirect(route('admin.administrators.index'))
            ->assertSessionHas('success', 'Administrator account created successfully.');

        $administrator = User::query()->where('email', 'new-admin@example.com')->firstOrFail();

        $this->assertSame('New Administrator', $administrator->name);
        $this->assertSame('Administrator', $administrator->usertype);
        $this->assertTrue((bool) $administrator->is_admin);
        $this->assertTrue($administrator->is_active);
        $this->assertNotNull($administrator->email_verified_at);
        $this->assertTrue(Hash::check('SecretPassword123', $administrator->password));
        $this->assertTrue($administrator->hasRole($role->slug));
        $this->assertSame(
            $actor->getKey(),
            $administrator->roles()->whereKey($role->getKey())->firstOrFail()->pivot->assigned_by
        );

        $log = AdminAuditLog::query()->where('action', 'administrator.created')->latest('id')->firstOrFail();

        $this->assertTrue($log->actor->is($actor));
        $this->assertSame($administrator->getKey(), $log->subject_id);
        $this->assertSame(User::class, $log->subject_type);
        $this->assertSame([$role->slug], $log->metadata['roles']);
        $this->assertArrayNotHasKey('password', $log->metadata);
    }

    public function test_administrator_creation_validates_email_password_and_roles(): void
    {
        $actor = $this->adminUser();
        $member = User::factory()->create(['email' => 'taken@example.com']);
        $role = $this->customRole(['dashboard.view']);

        $this->actingAs($actor)
            ->post(route('admin.administrators.store'), $this->administratorPayload([
                'email' => $member->email,
            ]))
            ->assertSessionHasErrors('email');

        $this->actingAs($actor)
            ->post(route('admin.administrators.store'), $this->administratorPayload([
                'email' => 'weak@example.com',
                'password' => 'short',
                'password_confirmation' => 'short',
            ]))
            ->assertSessionHasErrors('password');

        $this->actingAs($actor)
            ->post(route('admin.administrators.store'), $this->administratorPayload([
                'email' => 'mismatch@example.com',
                'password_confirmation' => 'DifferentPassword123',
            ]))
            ->assertSessionHasErrors('password');

        $this->actingAs($actor)
            ->post(route('admin.administrators.store'), $this->administratorPayload([
                'email' => 'noroles@example.com',
                'roles' => [],
            ]))
            ->assertSessionHasErrors('roles');

        $this->actingAs($actor)
            ->post(route('admin.administrators.store'), $this->administratorPayload([
                'email' => 'badrole@example.com',
                'roles' => [999999],
            ]))
            ->assertSessionHasErrors('roles.0');

        $this->assertDatabaseMissing('users', ['email' => 'weak@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'noroles@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'badrole@example.com']);
    }

    public function test_administrator_creation_ignores_mass_assignment_of_identity_and_status_fields(): void
    {
        $actor = $this->adminUser();
        $role = $this->customRole(['dashboard.view']);

        $this->actingAs($actor)
            ->post(route('admin.administrators.store'), $this->administratorPayload([
                'email' => 'mass-assigned-admin@example.com',
                'roles' => [$role->getKey()],
                'usertype' => 'User',
                'is_admin' => 0,
                'email_verified_at' => null,
            ]))
            ->assertRedirect(route('admin.administrators.index'));

        $administrator = User::query()->where('email', 'mass-assigned-admin@example.com')->firstOrFail();

        $this->assertSame('Administrator', $administrator->usertype);
        $this->assertTrue((bool) $administrator->is_admin);
        $this->assertNotNull($administrator->email_verified_at);
    }

    public function test_super_administrator_can_assign_system_roles(): void
    {
        $actor = $this->adminUser();
        $superRole = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail();
        $systemRole = Role::query()->where('slug', Role::SYSTEM_ADMIN_SLUG)->firstOrFail();

        $this->actingAs($actor)
            ->post(route('admin.administrators.store'), $this->administratorPayload([
                'email' => 'second-super@example.com',
                'roles' => [$superRole->getKey()],
            ]))
            ->assertRedirect(route('admin.administrators.index'));

        $second = User::query()->where('email', 'second-super@example.com')->firstOrFail();
        $this->assertTrue($second->isSuperAdministrator());

        $this->actingAs($actor)
            ->post(route('admin.administrators.store'), $this->administratorPayload([
                'email' => 'system-admin@example.com',
                'roles' => [$systemRole->getKey()],
            ]))
            ->assertRedirect(route('admin.administrators.index'));

        $system = User::query()->where('email', 'system-admin@example.com')->firstOrFail();
        $this->assertTrue($system->hasRole(Role::SYSTEM_ADMIN_SLUG));
        $this->assertFalse($system->isSuperAdministrator());
    }

    public function test_delegated_administrator_cannot_assign_system_or_protected_roles(): void
    {
        $actor = $this->administratorWithPermissions(['admins.manage']);
        $superRole = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail();
        $systemRole = Role::query()->where('slug', Role::SYSTEM_ADMIN_SLUG)->firstOrFail();
        $protectedRole = $this->customRole(['posts.view', 'admins.manage'], 'Protected Custom');
        $outsideRole = $this->customRole(['posts.view'], 'Outside Authority Role');

        $this->actingAs($actor)
            ->get(route('admin.administrators.create'))
            ->assertOk()
            ->assertDontSee('id="role-'.$superRole->getKey().'"', false)
            ->assertDontSee('id="role-'.$systemRole->getKey().'"', false)
            ->assertDontSee('id="role-'.$protectedRole->getKey().'"', false)
            ->assertDontSee('id="role-'.$outsideRole->getKey().'"', false);

        foreach ([$superRole, $systemRole, $protectedRole, $outsideRole] as $role) {
            $this->actingAs($actor)
                ->post(route('admin.administrators.store'), $this->administratorPayload([
                    'email' => 'blocked-'.$role->getKey().'@example.com',
                    'roles' => [$role->getKey()],
                ]))
                ->assertForbidden();

            $this->assertDatabaseMissing('users', ['email' => 'blocked-'.$role->getKey().'@example.com']);
        }
    }

    public function test_delegated_administrator_can_create_an_administrator_with_an_eligible_custom_role(): void
    {
        $actor = $this->administratorWithPermissions(['admins.manage', 'dashboard.view', 'posts.view']);
        $role = $this->customRole(['dashboard.view', 'posts.view'], 'Delegated Role');

        $this->actingAs($actor)
            ->post(route('admin.administrators.store'), $this->administratorPayload([
                'email' => 'delegated-created@example.com',
                'roles' => [$role->getKey()],
            ]))
            ->assertRedirect(route('admin.administrators.index'));

        $administrator = User::query()->where('email', 'delegated-created@example.com')->firstOrFail();

        $this->assertTrue($administrator->isAdministrator());
        $this->assertTrue($administrator->hasRole($role->slug));
    }

    public function test_delegated_administrator_cannot_manage_protected_administrators(): void
    {
        $actor = $this->administratorWithPermissions(['admins.manage']);
        $eligibleRole = $this->customRole(['dashboard.view']);

        $targets = [
            $this->adminUser(['email' => 'protected-super@example.com']),
            $this->systemAdministrator(['email' => 'protected-system@example.com']),
        ];

        $protectedCustom = $this->plainAdminUser(['email' => 'protected-custom@example.com']);
        $protectedCustomRole = $this->customRole(['dashboard.view', 'account_deletions.execute']);
        $protectedCustom->roles()->attach($protectedCustomRole, ['assigned_at' => now()]);
        $targets[] = $protectedCustom;

        $outsideCustom = $this->plainAdminUser(['email' => 'outside-authority@example.com']);
        $outsideCustomRole = $this->customRole(['posts.view']);
        $outsideCustom->roles()->attach($outsideCustomRole, ['assigned_at' => now()]);
        $targets[] = $outsideCustom;

        foreach ($targets as $target) {
            $this->actingAs($actor)
                ->get(route('admin.administrators.edit', $target))
                ->assertForbidden();

            $this->actingAs($actor)
                ->put(route('admin.administrators.update', $target), $this->administratorPayload([
                    'email' => $target->email,
                    'roles' => [$eligibleRole->getKey()],
                ]))
                ->assertForbidden();

            $this->actingAs($actor)
                ->patch(route('admin.administrators.status', $target), ['is_active' => 0])
                ->assertForbidden();
        }
    }

    public function test_super_administrator_can_edit_name_email_and_roles_without_changing_password(): void
    {
        $actor = $this->adminUser();
        $target = $this->administratorWithPermissions(
            ['dashboard.view'],
            ['name' => 'Old Name', 'email' => 'edit-target@example.com', 'password' => Hash::make('OriginalPass123')]
        );
        $oldPassword = $target->password;
        $oldRole = $target->roles()->firstOrFail();

        $newRole = $this->customRole(['dashboard.view', 'posts.view'], 'Edited Role');

        $this->actingAs($actor)
            ->put(route('admin.administrators.update', $target), $this->administratorPayload([
                'name' => 'New Name',
                'email' => 'edited-target@example.com',
                'roles' => [$newRole->getKey()],
                'password' => 'ShouldNotChange123',
                'usertype' => 'User',
                'is_admin' => 0,
            ]))
            ->assertRedirect(route('admin.administrators.index'))
            ->assertSessionHas('success', 'Administrator account updated successfully.');

        $target->refresh();

        $this->assertSame('New Name', $target->name);
        $this->assertSame('edited-target@example.com', $target->email);
        $this->assertSame($oldPassword, $target->password);
        $this->assertSame('Administrator', $target->usertype);
        $this->assertTrue((bool) $target->is_admin);
        $this->assertTrue($target->hasRole($newRole->slug));
        $this->assertFalse($target->hasRole($oldRole->slug));

        $log = AdminAuditLog::query()->where('action', 'administrator.updated')->latest('id')->firstOrFail();

        $this->assertSame($target->getKey(), $log->subject_id);
        $this->assertSame([$oldRole->slug], $log->metadata['roles']['before']);
        $this->assertSame([$newRole->slug], $log->metadata['roles']['after']);
        $this->assertSame('Old Name', $log->metadata['changes']['name']['from']);
        $this->assertSame('New Name', $log->metadata['changes']['name']['to']);
    }

    public function test_administrator_update_validates_unique_email_and_roles(): void
    {
        $actor = $this->adminUser();
        $first = $this->administratorWithPermissions([], ['email' => 'first-admin-unique@example.com']);
        $second = $this->administratorWithPermissions([], ['email' => 'second-admin-unique@example.com']);
        $secondRole = $second->roles()->firstOrFail();

        $this->actingAs($actor)
            ->put(route('admin.administrators.update', $second), $this->administratorPayload([
                'name' => $second->name,
                'email' => $first->email,
                'roles' => [$secondRole->getKey()],
            ]))
            ->assertSessionHasErrors('email');

        $this->actingAs($actor)
            ->put(route('admin.administrators.update', $second), $this->administratorPayload([
                'name' => $second->name,
                'email' => $second->email,
                'roles' => [999999],
            ]))
            ->assertSessionHasErrors('roles.0');

        $this->assertSame('second-admin-unique@example.com', $second->fresh()->email);
    }

    public function test_member_accounts_cannot_be_targeted_through_administrator_management(): void
    {
        $actor = $this->adminUser();
        $member = User::factory()->create(['email' => 'member-target@example.com']);
        $role = $this->customRole(['dashboard.view']);

        $this->actingAs($actor)->get(route('admin.administrators.edit', $member))->assertNotFound();
        $this->actingAs($actor)->put(route('admin.administrators.update', $member), $this->administratorPayload([
            'email' => $member->email,
            'roles' => [$role->getKey()],
        ]))->assertNotFound();
        $this->actingAs($actor)->patch(route('admin.administrators.status', $member), ['is_active' => 0])->assertNotFound();

        $this->assertSame('User', $member->fresh()->usertype);
    }

    public function test_last_active_super_administrator_cannot_be_deactivated(): void
    {
        $super = $this->adminUser(['email' => 'last-super@example.com']);

        $this->actingAs($super)
            ->from(route('admin.administrators.index'))
            ->patch(route('admin.administrators.status', $super), ['is_active' => 0])
            ->assertRedirect(route('admin.administrators.index'))
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($super->fresh()->is_active);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'administrator.status_changed']);
    }

    public function test_last_active_super_administrator_cannot_lose_the_super_role(): void
    {
        $super = $this->adminUser(['email' => 'last-super@example.com']);
        $otherRole = $this->customRole(['dashboard.view'], 'Replacement Role');

        $this->actingAs($super)
            ->from(route('admin.administrators.edit', $super))
            ->put(route('admin.administrators.update', $super), $this->administratorPayload([
                'name' => $super->name,
                'email' => $super->email,
                'roles' => [$otherRole->getKey()],
            ]))
            ->assertRedirect(route('admin.administrators.edit', $super))
            ->assertSessionHasErrors('roles');

        $super->refresh();

        $this->assertTrue($super->isSuperAdministrator());
        $this->assertTrue($super->hasRole(Role::SUPER_ADMIN_SLUG));
        $this->assertFalse($super->hasRole($otherRole->slug));
    }

    public function test_last_super_administrator_can_be_deactivated_when_another_active_super_exists(): void
    {
        $actor = $this->adminUser(['email' => 'first-super@example.com']);
        $second = $this->adminUser(['email' => 'second-super@example.com']);

        $this->actingAs($actor)
            ->patch(route('admin.administrators.status', $second), ['is_active' => 0])
            ->assertSessionHas('success', 'Administrator account deactivated.');

        $this->assertFalse($second->fresh()->is_active);

        $log = AdminAuditLog::query()->where('action', 'administrator.status_changed')->latest('id')->firstOrFail();
        $this->assertSame($second->getKey(), $log->subject_id);
        $this->assertFalse($log->metadata['to']);
    }

    public function test_inactive_or_non_super_administrators_do_not_satisfy_last_super_protection(): void
    {
        $activeSuper = $this->adminUser(['email' => 'active-super@example.com']);
        $inactiveSuper = $this->adminUser(['email' => 'inactive-super@example.com']);
        $inactiveSuper->forceFill(['is_active' => false])->save();

        $system = $this->systemAdministrator(['email' => 'system-only@example.com']);
        $member = User::factory()->create(['email' => 'member-super@example.com', 'usertype' => 'User']);
        $superRole = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail();
        $member->roles()->attach($superRole, ['assigned_at' => now()]);

        $this->assertTrue($system->isAdministrator());
        $this->assertFalse($member->isSuperAdministrator());

        $this->actingAs($activeSuper)
            ->from(route('admin.administrators.index'))
            ->patch(route('admin.administrators.status', $activeSuper), ['is_active' => 0])
            ->assertSessionHasErrors('is_active');

        $this->assertTrue($activeSuper->fresh()->is_active);
        $this->assertFalse($inactiveSuper->fresh()->is_active);
    }

    public function test_super_administrator_can_remove_their_own_super_role_when_another_active_super_remains(): void
    {
        $actor = $this->adminUser(['email' => 'self-edit-super@example.com']);
        $otherSuper = $this->adminUser(['email' => 'backup-super@example.com']);
        $otherRole = $this->customRole(['dashboard.view'], 'After Super Role');

        $this->actingAs($actor)
            ->put(route('admin.administrators.update', $actor), $this->administratorPayload([
                'name' => $actor->name,
                'email' => $actor->email,
                'roles' => [$otherRole->getKey()],
            ]))
            ->assertRedirect(route('admin.administrators.index'))
            ->assertSessionHas('success', 'Administrator account updated successfully.');

        $actor = $actor->fresh();

        $this->assertFalse($actor->isSuperAdministrator());
        $this->assertTrue($actor->hasRole($otherRole->slug));
        $this->assertTrue($otherSuper->fresh()->isSuperAdministrator());
    }

    public function test_super_administrator_can_deactivate_their_own_account_when_another_active_super_remains(): void
    {
        $actor = $this->adminUser(['email' => 'self-deactivate-super@example.com']);
        $otherSuper = $this->adminUser(['email' => 'remaining-super-two@example.com']);

        $this->actingAs($actor)
            ->patch(route('admin.administrators.status', $actor), ['is_active' => 0])
            ->assertSessionHas('success', 'Administrator account deactivated.');

        $this->assertFalse($actor->fresh()->is_active);
        $this->assertTrue($otherSuper->fresh()->is_active);
        $this->assertTrue($otherSuper->fresh()->isSuperAdministrator());
    }

    public function test_another_active_super_can_remove_the_super_role_when_one_remains(): void
    {
        $actor = $this->adminUser(['email' => 'remaining-super@example.com']);
        $target = $this->adminUser(['email' => 'removable-super@example.com']);
        $otherRole = $this->customRole(['dashboard.view'], 'Non Super Role');

        $this->actingAs($actor)
            ->put(route('admin.administrators.update', $target), $this->administratorPayload([
                'name' => $target->name,
                'email' => $target->email,
                'roles' => [$otherRole->getKey()],
            ]))
            ->assertRedirect(route('admin.administrators.index'))
            ->assertSessionHas('success', 'Administrator account updated successfully.');

        $target->refresh();

        $this->assertFalse($target->isSuperAdministrator());
        $this->assertTrue($target->hasRole($otherRole->slug));
        $this->assertTrue($actor->fresh()->isSuperAdministrator());

        $log = AdminAuditLog::query()->where('action', 'administrator.updated')->latest('id')->firstOrFail();
        $this->assertContains(Role::SUPER_ADMIN_SLUG, $log->metadata['roles']['before']);
        $this->assertNotContains(Role::SUPER_ADMIN_SLUG, $log->metadata['roles']['after']);
    }

    public function test_deactivation_and_reactivation_preserve_existing_roles(): void
    {
        $actor = $this->adminUser();
        $target = $this->administratorWithPermissions(['dashboard.view'], ['email' => 'status-target@example.com']);
        $role = $target->roles()->firstOrFail();

        $this->actingAs($actor)
            ->patch(route('admin.administrators.status', $target), ['is_active' => 0])
            ->assertSessionHas('success', 'Administrator account deactivated.');

        $target->refresh();
        $this->assertFalse($target->is_active);
        $this->assertTrue($target->hasRole($role->slug));
        $this->assertFalse($target->hasPermissionTo('dashboard.view'));

        $this->actingAs($actor)
            ->patch(route('admin.administrators.status', $target), ['is_active' => 1])
            ->assertSessionHas('success', 'Administrator account activated.');

        $target->refresh();
        $this->assertTrue($target->is_active);
        $this->assertTrue($target->hasRole($role->slug));
        $this->assertTrue($target->hasPermissionTo('dashboard.view'));

        $logs = AdminAuditLog::query()
            ->where('action', 'administrator.status_changed')
            ->where('subject_id', $target->getKey())
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $logs);
        $this->assertTrue($logs[0]->metadata['to'] === false);
        $this->assertTrue($logs[1]->metadata['to'] === true);
    }

    public function test_status_route_deactivation_revokes_an_existing_session(): void
    {
        $actor = $this->adminUser(['email' => 'status-actor@example.com']);
        $target = $this->administratorWithPermissions(
            ['dashboard.view'],
            ['email' => 'session-target@example.com', 'password' => Hash::make('password')]
        );

        $this->post(route('login.store'), [
            'email' => 'session-target@example.com',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get(route('admin.dashboard'))->assertOk();

        $this->actingAs($actor)
            ->patch(route('admin.administrators.status', $target), ['is_active' => 0])
            ->assertSessionHas('success', 'Administrator account deactivated.');

        $this->app['auth']->forgetGuards();

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_administrator_index_lists_only_administrators_with_search_and_status_filters(): void
    {
        $actor = $this->adminUser(['email' => 'filter-super@example.com']);
        $active = $this->administratorWithPermissions(['dashboard.view'], ['name' => 'Active Admin Only', 'email' => 'active-admin@example.com']);
        $inactive = $this->administratorWithPermissions(['dashboard.view'], ['name' => 'Inactive Admin', 'email' => 'inactive-admin@example.com']);
        $inactive->forceFill(['is_active' => false])->save();
        $member = User::factory()->create(['name' => 'Member Person', 'email' => 'member-person@example.com']);

        $this->actingAs($actor)
            ->get(route('admin.administrators.index'))
            ->assertOk()
            ->assertSee('Active Admin')
            ->assertSee('Inactive Admin')
            ->assertDontSee('Member Person');

        $this->actingAs($actor)
            ->get(route('admin.administrators.index', ['search' => 'Active Admin Only']))
            ->assertOk()
            ->assertSee('Active Admin Only')
            ->assertDontSee('Inactive Admin');

        $this->actingAs($actor)
            ->get(route('admin.administrators.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('Inactive Admin')
            ->assertDontSee('Active Admin');

        $this->assertNotSame($member->getKey(), $active->getKey());
    }

    public function test_sidebar_shows_access_control_only_to_authorized_administrators(): void
    {
        $super = $this->adminUser();

        $this->actingAs($super)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.administrators.index'), false)
            ->assertSee(route('admin.roles.index'), false);

        $system = $this->systemAdministrator(['email' => 'system-sidebar@example.com']);

        $this->actingAs($system)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.administrators.index'), false)
            ->assertDontSee(route('admin.roles.index'), false);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function administratorPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Administrator User',
            'email' => 'administrator@example.com',
            'password' => 'SecretPassword123',
            'password_confirmation' => 'SecretPassword123',
            'roles' => [],
            'is_active' => 1,
        ], $overrides);
    }
}
