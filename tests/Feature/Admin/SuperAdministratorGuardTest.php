<?php

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use App\Services\Rbac\SuperAdministratorGuard;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class SuperAdministratorGuardTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_only_active_valid_super_administrators_are_counted(): void
    {
        $guard = app(SuperAdministratorGuard::class);

        $this->adminUser(['email' => 'count-active@example.com']);
        $inactive = $this->adminUser(['email' => 'count-inactive@example.com']);
        $inactive->forceFill(['is_active' => false])->save();

        $member = User::factory()->create(['usertype' => 'User']);
        $superRole = Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->firstOrFail();
        $member->roles()->attach($superRole, ['assigned_at' => now()]);

        $this->systemAdministrator(['email' => 'count-system@example.com']);
        $this->administratorWithPermissions(['dashboard.view'], ['email' => 'count-custom@example.com']);

        $this->assertSame(1, $guard->countActive());
    }

    public function test_multiple_active_super_administrators_are_counted(): void
    {
        $this->adminUser(['email' => 'multi-a@example.com']);
        $this->adminUser(['email' => 'multi-b@example.com']);

        $this->assertSame(2, app(SuperAdministratorGuard::class)->countActive());
    }

    public function test_missing_protected_role_fails_closed_and_rolls_back_the_mutation(): void
    {
        $super = $this->adminUser(['email' => 'missing-role-super@example.com']);

        Role::query()->where('slug', Role::SUPER_ADMIN_SLUG)->delete();

        $guard = app(SuperAdministratorGuard::class);

        $this->assertSame(0, $guard->countActive());

        try {
            $guard->mutate(
                $super->fresh(),
                fn (User $locked) => $locked->forceFill(['is_active' => false])->save(),
                'is_active'
            );

            $this->fail('The guard should reject mutations when no valid Super Administrator exists.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('is_active', $exception->errors());
        }

        $this->assertTrue($super->fresh()->is_active);
    }
}
