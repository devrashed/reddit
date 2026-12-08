<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_guests_are_redirected_from_change_password(): void
    {
        $this->get(route('admin.change-password.edit'))->assertRedirect('/login');
        $this->put(route('admin.change-password.update'), [
            'current_password' => 'password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect('/login');
    }

    public function test_administrator_can_view_the_change_password_page(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get(route('admin.change-password.edit'))
            ->assertOk()
            ->assertSee('Change Password')
            ->assertSee('Current Password')
            ->assertSee('New Password')
            ->assertSee('Confirm New Password')
            ->assertSee('Administrator')
            ->assertSee($admin->email);
    }

    public function test_administrator_can_change_their_password(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.change-password.update'), [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Password updated successfully.');

        $this->assertTrue(Hash::check('new-password-123', $admin->fresh()->password));
        $this->assertFalse(Hash::check('password', $admin->fresh()->password));
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->from(route('admin.change-password.edit'))
            ->put(route('admin.change-password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect(route('admin.change-password.edit'))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_password_confirmation_must_match(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.change-password.update'), [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'different-password',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_new_password_must_be_at_least_eight_characters(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.change-password.update'), [
                'current_password' => 'password',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');
    }

    /** @return array<string, array{0: string}> */
    public static function weakPasswords(): array
    {
        return ['too short' => ['abc123'], 'letters only' => ['onlyletters'], 'numbers only' => ['123456789']];
    }

    #[DataProvider('weakPasswords')]
    public function test_admin_password_must_follow_the_shared_policy(string $weak): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.change-password.update'), [
                'current_password' => 'password',
                'password' => $weak,
                'password_confirmation' => $weak,
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_admin_password_with_letters_and_numbers_is_accepted(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.change-password.update'), [
                'current_password' => 'password',
                'password' => 'abcdefg1',
                'password_confirmation' => 'abcdefg1',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('abcdefg1', $admin->fresh()->password));
    }

    public function test_admin_new_password_must_differ_from_the_current_one(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->put(route('admin.change-password.update'), [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_users_table_has_usertype_and_administrators_are_labeled(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'usertype'));

        $admin = $this->adminUser();
        $user = User::factory()->create();

        $this->assertSame('Administrator', $admin->usertype);
        $this->assertSame('User', $user->usertype);
    }
}
