<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class LegacyAuthorizationTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_usertype_and_is_admin_cannot_be_mass_assigned(): void
    {
        $user = User::query()->create([
            'name' => 'Mass Assigned',
            'email' => 'mass-assigned@example.com',
            'password' => 'SecretPassword123',
            'usertype' => 'Administrator',
            'is_admin' => true,
        ]);

        $user = $user->fresh();

        $this->assertSame('User', $user->usertype);
        $this->assertFalse((bool) $user->is_admin);

        $user->fill(['usertype' => 'Administrator', 'is_admin' => true]);

        $this->assertSame('User', $user->usertype);
        $this->assertFalse((bool) $user->is_admin);
    }

    public function test_registration_payload_cannot_promote_the_new_account(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Crafted Registrant',
            'email' => 'crafted-registrant@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'usertype' => 'Administrator',
            'is_admin' => 1,
        ])->assertRedirect(route('register', ['tab' => 'login']));

        $user = User::query()->where('email', 'crafted-registrant@example.com')->firstOrFail();

        $this->assertSame('User', $user->usertype);
        $this->assertFalse((bool) $user->is_admin);
        $this->assertFalse($user->isAdministrator());
    }

    public function test_member_with_legacy_is_admin_flag_cannot_access_the_admin_area(): void
    {
        $member = User::factory()->create(['usertype' => 'User']);
        $member->forceFill(['is_admin' => true])->save();

        $this->assertTrue((bool) $member->fresh()->is_admin);
        $this->assertFalse($member->fresh()->isAdministrator());

        $this->actingAs($member->fresh())
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_administrator_usertype_is_authorized_by_rbac_even_without_the_legacy_flag(): void
    {
        $administrator = User::factory()->create([
            'usertype' => 'Administrator',
            'is_admin' => false,
        ]);

        $this->assignSuperAdministratorRole($administrator);

        $administrator->refresh();

        $this->assertFalse((bool) $administrator->is_admin);
        $this->assertTrue($administrator->isAdministrator());
        $this->assertTrue($administrator->isSuperAdministrator());

        $this->actingAs($administrator)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_self_service_password_routes_still_require_active_administrator_identity(): void
    {
        $this->get(route('admin.change-password.edit'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.change-password.edit'))
            ->assertForbidden();

        $inactive = $this->adminUser(['is_active' => false, 'email' => 'inactive-password-admin@example.com']);

        $this->actingAs($inactive)
            ->get(route('admin.change-password.edit'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_member_with_admin_permissions_and_super_role_is_still_denied(): void
    {
        $member = User::factory()->create(['usertype' => 'User', 'is_admin' => true]);
        $superRole = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail();
        $member->roles()->attach($superRole, ['assigned_at' => now()]);
        $member->forgetPermissionCache();

        $this->assertFalse($member->isSuperAdministrator());
        $this->assertFalse($member->can('dashboard.view'));

        $this->actingAs($member)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
