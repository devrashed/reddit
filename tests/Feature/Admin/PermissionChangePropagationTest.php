<?php

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Services\Rbac\RbacAuthority;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class PermissionChangePropagationTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_role_permission_changes_take_effect_on_the_next_request(): void
    {
        $actor = $this->adminUser();
        $target = $this->administratorWithPermissions(
            ['dashboard.view', 'posts.view'],
            ['email' => 'permission-target@example.com']
        );
        $role = $target->roles()->firstOrFail();

        $this->actingAs($target)->get(route('admin.reddit-posts.index'))->assertOk();

        $this->actingAs($actor)
            ->put(route('admin.roles.update', $role), [
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'permissions' => ['dashboard.view'],
            ])
            ->assertRedirect(route('admin.roles.index'));

        $target = $target->fresh();

        $this->actingAs($target)->get(route('admin.reddit-posts.index'))->assertForbidden();
        $this->actingAs($target)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_authoritative_authority_state_bypasses_a_warm_request_memo(): void
    {
        $actor = $this->administratorWithPermissions([
            'roles.view',
            'roles.manage',
            'dashboard.view',
        ], ['email' => 'authoritative-state@example.com']);

        $this->assertTrue($actor->can('roles.manage'));

        $role = $actor->roles()->firstOrFail();

        $role->permissions()->detach(
            Permission::query()->where('slug', 'roles.manage')->value('id')
        );

        $authority = app(RbacAuthority::class);
        $state = $authority->authoritativeState($actor);

        $this->assertNotContains('roles.manage', $state['permissions']);
        $this->assertFalse($authority->canModifyRole($actor, $role->fresh('permissions')));
    }

    public function test_role_removal_from_an_administrator_takes_effect_on_the_next_request(): void
    {
        $actor = $this->adminUser();
        $target = $this->plainAdminUser(['email' => 'role-removal-target@example.com']);
        $reducedRole = $this->customRole(['dashboard.view'], 'Reduced Role');
        $fullRole = $this->customRole(['dashboard.view', 'posts.view'], 'Full Role');

        $target->roles()->attach($fullRole, ['assigned_at' => now()]);
        $target->forgetPermissionCache();

        $this->actingAs($target)->get(route('admin.reddit-posts.index'))->assertOk();

        $this->actingAs($actor)
            ->put(route('admin.administrators.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'roles' => [$reducedRole->getKey()],
            ])
            ->assertRedirect(route('admin.administrators.index'));

        $target = $target->fresh();

        $this->assertFalse($target->hasRole($fullRole->slug));
        $this->assertTrue($target->hasRole($reducedRole->slug));

        $this->actingAs($target)->get(route('admin.reddit-posts.index'))->assertForbidden();
        $this->actingAs($target)->get(route('admin.dashboard'))->assertOk();
    }
}
