<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class AccountStatusTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    public function test_guests_are_redirected_to_login_from_the_account_page(): void
    {
        $this->get(route('account.show'))->assertRedirect(route('login'));
    }

    public function test_members_can_view_their_account_status_and_plans(): void
    {
        $user = User::factory()->create([
            'name' => 'Member One',
            'email' => 'member@example.com',
        ]);

        $this->actingAs($user)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('Account status')
            ->assertSee('Member One')
            ->assertSee('member@example.com')
            ->assertSee('No active subscription')
            ->assertSee('Starter')
            ->assertSee('Lifetime')
            ->assertSee('Choose Starter')
            ->assertSee('Get Lifetime Access');
    }

    public function test_administrators_see_a_link_to_the_admin_dashboard(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('Administrator access')
            ->assertSee('Open admin dashboard')
            ->assertSee(route('admin.dashboard'), false);
    }

    public function test_authenticated_members_cannot_access_the_admin_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
