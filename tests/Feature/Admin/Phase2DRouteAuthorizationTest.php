<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class Phase2DRouteAuthorizationTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_outsider_cannot_reach_role_or_administrator_endpoints_with_any_method(): void
    {
        $outsider = $this->administratorWithPermissions(['dashboard.view']);
        $role = $this->customRole(['dashboard.view']);
        $target = $this->plainAdminUser(['email' => 'untouchable-admin@example.com']);
        $target->roles()->attach($role, ['assigned_at' => now()]);

        $rolePayload = [
            'name' => 'Hacked Role',
            'slug' => 'hacked-role',
            'permissions' => ['admins.manage'],
        ];

        $administratorPayload = [
            'name' => 'Hacked Administrator',
            'email' => 'hacked-admin@example.com',
            'password' => 'SecretPassword123',
            'password_confirmation' => 'SecretPassword123',
            'roles' => [$role->getKey()],
        ];

        $this->actingAs($outsider)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.roles.create'))->assertForbidden();
        $this->actingAs($outsider)->post(route('admin.roles.store'), $rolePayload)->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.roles.edit', $role))->assertForbidden();
        $this->actingAs($outsider)->put(route('admin.roles.update', $role), $rolePayload)->assertForbidden();
        $this->actingAs($outsider)->delete(route('admin.roles.destroy', $role))->assertForbidden();

        $this->actingAs($outsider)->get(route('admin.administrators.index'))->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.administrators.create'))->assertForbidden();
        $this->actingAs($outsider)->post(route('admin.administrators.store'), $administratorPayload)->assertForbidden();
        $this->actingAs($outsider)->get(route('admin.administrators.edit', $target))->assertForbidden();
        $this->actingAs($outsider)->put(route('admin.administrators.update', $target), $administratorPayload)->assertForbidden();
        $this->actingAs($outsider)->patch(route('admin.administrators.status', $target), ['is_active' => 0])->assertForbidden();

        $this->assertDatabaseMissing('roles', ['slug' => 'hacked-role']);
        $this->assertDatabaseMissing('users', ['email' => 'hacked-admin@example.com']);
        $this->assertTrue($target->fresh()->is_active);
        $this->assertSame($role->fresh()->name, $role->name);
    }

    public function test_member_and_inactive_administrator_cannot_reach_new_endpoints(): void
    {
        $member = User::factory()->create();

        $this->actingAs($member)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.administrators.index'))->assertForbidden();
        $this->actingAs($member)->post(route('admin.roles.store'), [])->assertForbidden();
        $this->actingAs($member)->post(route('admin.administrators.store'), [])->assertForbidden();

        $inactive = $this->adminUser(['is_active' => false, 'email' => 'inactive-routes@example.com']);

        $this->actingAs($inactive)->get(route('admin.roles.index'))->assertRedirect(route('login'));
        $this->actingAs($inactive)->get(route('admin.administrators.index'))->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
