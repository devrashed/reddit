<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['auth.email_verification' => true]);
    }

    public function test_unverified_members_can_sign_in_but_land_on_billing(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'member@example.com',
            'password' => Hash::make('Password123'),
        ]);

        $this->post(route('member.login.store'), [
            'email' => $user->email,
            'password' => 'Password123',
        ])
            ->assertRedirect(route('billing'))
            ->assertSessionHas('warning');

        $this->assertAuthenticatedAs($user);
    }

    public function test_guests_can_verify_with_a_signed_url_and_are_redirected_to_login(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'member@example.com']);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->get($url)
            ->assertRedirect(route('register', ['tab' => 'login']))
            ->assertSessionHas('success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertGuest();

        $this->post(route('member.login.store'), [
            'email' => 'member@example.com',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_guests_can_request_a_new_verification_link_without_account_enumeration(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create(['email' => 'member@example.com']);

        $this->from(route('register', ['tab' => 'login']))
            ->post(route('verification.send'), ['email' => 'member@example.com'])
            ->assertRedirect(route('register', ['tab' => 'login']))
            ->assertSessionHas('success');

        Notification::assertSentTo($user, VerifyEmail::class);

        $this->post(route('verification.send'), ['email' => 'missing@example.com'])
            ->assertSessionHas('success');

        Notification::assertCount(1);
    }

    public function test_the_verification_notice_shows_the_user_email(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'member@example.com']);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verify your email address')
            ->assertSee('member@example.com')
            ->assertSee('Resend verification email');
    }

    public function test_verified_users_are_redirected_away_from_the_verification_notice(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_email_can_be_verified_with_a_signed_url(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'member@example.com']);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->getKey(),
            'hash' => sha1($user->getEmailForVerification()),
        ]);

        $this->actingAs($user)
            ->get($url)
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_email_cannot_be_verified_with_a_mismatched_hash(): void
    {
        $user = User::factory()->unverified()->create();

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->getKey(),
            'hash' => sha1('wrong-email@example.com'),
        ]);

        $this->actingAs($user)->get($url)->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_email_cannot_be_verified_with_an_invalid_signature(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('verification.verify', [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ]))
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_the_verification_email_can_be_resent(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('success', 'A new verification link has been sent to your email address.');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verified_users_do_not_receive_another_verification_email(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('verification.send'))
            ->assertRedirect(route('dashboard'));

        Notification::assertNothingSent();
    }
}
