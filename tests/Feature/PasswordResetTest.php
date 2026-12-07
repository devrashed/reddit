<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_forgot_password_screen_can_be_rendered(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset your password')
            ->assertSee('Email reset link');
    }

    public function test_a_password_reset_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'member@example.com']);

        $this->post(route('password.email'), ['email' => 'Member@Example.com'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_a_reset_link_is_not_sent_for_an_unknown_email(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'missing@example.com'])
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_the_reset_password_screen_can_be_rendered(): void
    {
        $this->get(route('password.reset', ['token' => 'plain-token', 'email' => 'member@example.com']))
            ->assertOk()
            ->assertSee('Choose a new password')
            ->assertSee('plain-token', false)
            ->assertSee('member@example.com');
    }

    public function test_a_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'password' => Hash::make('OldPassword123'),
        ]);

        $token = Password::broker()->createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])
            ->assertRedirect(route('register', ['tab' => 'login']))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewPassword123', $user->fresh()->password));
        $this->assertFalse(Hash::check('OldPassword123', $user->fresh()->password));
    }

    public function test_a_password_cannot_be_reset_with_an_invalid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'member@example.com',
            'password' => Hash::make('OldPassword123'),
        ]);

        $this->from(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->post(route('password.store'), [
                'token' => 'invalid-token',
                'email' => $user->email,
                'password' => 'NewPassword123',
                'password_confirmation' => 'NewPassword123',
            ])
            ->assertRedirect(route('password.reset', ['token' => 'invalid-token', 'email' => $user->email]))
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('OldPassword123', $user->fresh()->password));
    }

    public function test_reset_passwords_require_confirmation_and_minimum_length(): void
    {
        $this->post(route('password.store'), [
            'token' => 'plain-token',
            'email' => 'member@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');
    }
}
