<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_registration_screen_can_be_rendered(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your account')
            ->assertSee('Full name')
            ->assertSee('Email address')
            ->assertSee('Confirm password')
            ->assertSee('Create account');
    }

    public function test_the_member_access_page_shows_login_and_signup_tabs(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Sign Up')
            ->assertSee('Login')
            ->assertSee('Welcome back')
            ->assertSee('data-active-tab="signup"', false)
            ->assertSee('action="'.route('register.store').'"', false)
            ->assertSee('action="'.route('member.login.store').'"', false);
    }

    public function test_the_member_access_page_uses_the_public_layout_and_centered_card(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('site-navbar', false)
            ->assertSee('member-access-section', false)
            ->assertSee('member-access-card', false)
            ->assertSee('site-footer', false)
            ->assertSee(config('app.name'));
    }

    public function test_the_login_tab_can_be_selected_from_the_member_access_link(): void
    {
        $this->get(route('register', ['tab' => 'login']))
            ->assertOk()
            ->assertSee('data-active-tab="login"', false)
            ->assertSee('Welcome back');
    }

    public function test_new_users_are_signed_in_with_an_unverified_email(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'Jane@Example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response
            ->assertRedirect(route('billing'))
            ->assertSessionHas('success');

        $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('Jane Doe', $user->name);
        $this->assertSame('User', $user->usertype);
        $this->assertFalse($user->is_admin);
        $this->assertTrue(Hash::check('Password123', $user->password));
        $this->assertFalse($user->hasVerifiedEmail());

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_never_auto_verifies_even_when_email_verification_is_disabled(): void
    {
        config(['auth.email_verification' => false]);
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('billing'));

        $this->assertAuthenticated();

        $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_requires_a_full_name(): void
    {
        $this->post(route('register.store'), [
            'name' => '',
            'email' => 'jane@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors('name');

        $this->assertGuest();
    }

    public function test_registration_requires_a_valid_email(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'not-an-email',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_email_addresses_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'Taken@Example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])
            ->assertSessionHasErrors([
                'email' => 'An account with this email address already exists.',
            ]);

        $this->assertGuest();
        $this->assertSame(1, User::query()->count());
    }

    public function test_password_must_be_at_least_eight_characters(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_password_confirmation_must_match(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Different123',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_password_must_include_letters_and_numbers(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'onlyletters',
            'password_confirmation' => 'onlyletters',
        ])->assertSessionHasErrors('password');

        $this->assertGuest();
    }

    public function test_authenticated_users_are_redirected_away_from_registration(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_verification_email_is_sent_when_email_verification_is_enabled(): void
    {
        config(['auth.email_verification' => true]);

        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ])->assertRedirect(route('billing'));

        $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }
}
