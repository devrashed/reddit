<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_guests_are_redirected_from_the_admin_area_to_the_login_screen(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_guests_cannot_access_protected_member_or_admin_routes(): void
    {
        $routes = [
            route('dashboard'),
            route('account.show'),
            route('billing'),
            route('member.workspace'),
            route('admin.dashboard'),
            route('admin.users.index'),
            route('admin.subscriptions.index'),
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertRedirect(route('login'));
        }
    }

    public function test_the_admin_login_screen_can_be_rendered(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Administrator sign in')
            ->assertSee('Forgot password?')
            ->assertSee('member access page');
    }

    public function test_an_administrator_can_authenticate(): void
    {
        $admin = $this->adminUser();

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_administrator_usertype_authenticates_through_admin_login_without_is_admin_flag(): void
    {
        $admin = User::factory()->create([
            'email' => 'usertype-admin@example.com',
            'usertype' => 'Administrator',
        ]);

        $this->assertFalse((bool) $admin->is_admin);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_administrator_accounts_cannot_use_the_member_login_tab(): void
    {
        $admin = $this->adminUser(['email' => 'admin-member-tab@example.com']);

        $this->post(route('member.login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_member_usertype_is_authoritative_even_if_legacy_is_admin_flag_is_set(): void
    {
        $user = User::factory()->create([
            'email' => 'legacy-admin@example.com',
            'usertype' => 'User',
        ]);
        $user->forceFill(['is_admin' => true])->save();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('register', ['tab' => 'login']))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_non_admin_user_is_redirected_to_the_user_dashboard_after_login(): void
    {
        $user = User::factory()->create(['email' => 'member@example.com']);

        $this->post(route('member.login.store'), [
            'email' => 'Member@Example.com',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_non_admin_user_is_not_sent_to_an_intended_admin_url(): void
    {
        $user = User::factory()->create(['email' => 'member@example.com']);

        $this->get('/admin')->assertRedirect('/login');

        $this->post(route('member.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_members_are_redirected_from_login_to_their_dashboard(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_authenticated_admins_are_redirected_from_login_to_the_admin_dashboard(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get(route('login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_member_credentials_are_rejected_on_the_admin_login_page(): void
    {
        $user = User::factory()->create(['email' => 'member@example.com']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('register', ['tab' => 'login']))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authentication_fails_with_an_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post(route('member.login.store'), [
            'email' => $user->email,
            'password' => 'not-the-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_authenticated_non_admin_users_receive_a_forbidden_response(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden()
            ->assertSee('Administrator access required');
    }

    public function test_an_authenticated_administrator_can_log_out(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_a_member_logout_returns_to_the_member_login_tab(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('register', ['tab' => 'login']));

        $this->assertGuest();
    }
}
