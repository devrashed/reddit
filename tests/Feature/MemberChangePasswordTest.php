<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    public function test_guests_are_redirected_from_member_change_password(): void
    {
        $this->get(route('account.password.edit'))->assertRedirect(route('login'));

        $this->put(route('account.password.update'), [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'));
    }

    public function test_members_can_view_the_change_password_page(): void
    {
        $user = User::factory()->create(['email' => 'member@example.com']);

        $this->actingAs($user)
            ->get(route('account.password.edit'))
            ->assertOk()
            ->assertSee('Change password')
            ->assertSee('Current password')
            ->assertSee('New password')
            ->assertSee('Confirm new password')
            ->assertSee('Change Password')
            ->assertSee('member-sidebar')
            ->assertSee($user->email);
    }

    public function test_pending_members_can_change_their_password(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->create([
            'package_id' => $this->package()->id,
        ]);

        $this->actingAs($user)
            ->get(route('account.password.edit'))
            ->assertOk()
            ->assertSee('Change password');
    }

    public function test_members_can_change_their_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('account.password.edit'))
            ->put(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('account.password.edit'))
            ->assertSessionHas('success', 'Password updated successfully.');

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertFalse(Hash::check('password', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_current_password_is_rejected_for_members(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('account.password.edit'))
            ->put(route('account.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('account.password.edit'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_member_password_confirmation_must_match(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'different-password',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_member_new_password_must_be_at_least_eight_characters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_member_new_password_must_differ_from_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_member_account_page_links_to_change_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('Change Password')
            ->assertSee(route('account.password.edit'), false);
    }

    private function package(): SubscriptionPackage
    {
        return SubscriptionPackage::query()->where('slug', 'starter')->firstOrFail();
    }
}
