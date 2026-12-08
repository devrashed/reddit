<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EmailChangeCompletedNotification;
use App\Notifications\EmailChangeVerificationNotification;
use App\Services\Account\EmailChangeService;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\FakesFailingMail;
use Tests\TestCase;

class MemberProfileTest extends TestCase
{
    use FakesFailingMail, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    private function member(array $attributes = []): User
    {
        return User::factory()->create($attributes + ['email' => 'old@example.com']);
    }

    /** Request a change and return [raw token, user]. */
    private function requestChange(User $user, string $email = 'new@example.com'): string
    {
        Notification::fake();
        $this->actingAs($user)->post(route('account.email.request'), [
            'new_email' => $email,
            'current_password' => 'password',
        ])->assertSessionHasNoErrors();

        $token = null;
        Notification::assertSentOnDemand(EmailChangeVerificationNotification::class, function ($n, $channels, $notifiable) use (&$token, $email) {
            $token = (fn () => $this->token)->call($n);

            return $notifiable->routes['mail'] === strtolower(trim($email));
        });

        return $token;
    }

    // ---- Name ----

    public function test_guests_cannot_use_profile_routes(): void
    {
        $this->get(route('account.profile.edit'))->assertRedirect(route('login'));
        $this->put(route('account.profile.update'), ['name' => 'X Y'])->assertRedirect(route('login'));
        $this->post(route('account.email.request'), [])->assertRedirect(route('login'));
        $this->get(route('account.email.confirm', str_repeat('a', 64)))->assertRedirect(route('login'));
    }

    public function test_member_can_view_profile_and_update_name(): void
    {
        $user = $this->member(['name' => 'Old Name']);

        $this->actingAs($user)->get(route('account.profile.edit'))->assertOk()->assertSee('Old Name')->assertSee('old@example.com');

        $this->actingAs($user)->put(route('account.profile.update'), ['name' => '  New Name  ', 'email' => 'evil@example.com', 'usertype' => 'Administrator'])
            ->assertRedirect(route('account.profile.edit'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('old@example.com', $user->email);
        $this->assertSame('User', $user->usertype);
    }

    public function test_name_validation(): void
    {
        $user = $this->member(['name' => 'Keep']);

        foreach (['', '   ', 'A', str_repeat('a', 256)] as $bad) {
            $this->actingAs($user)->put(route('account.profile.update'), ['name' => $bad])->assertSessionHasErrors('name');
        }

        $this->assertSame('Keep', $user->fresh()->name);
    }

    public function test_administrators_cannot_use_member_profile(): void
    {
        $admin = User::factory()->create(['usertype' => 'Administrator']);

        $this->actingAs($admin)->get(route('account.profile.edit'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->put(route('account.profile.update'), ['name' => 'Hacked'])->assertForbidden();
        $this->actingAs($admin)->post(route('account.email.request'), ['new_email' => 'a@b.com', 'current_password' => 'password'])->assertForbidden();
    }

    // ---- Email request ----

    public function test_email_change_request_keeps_old_email_and_notifies_new_address(): void
    {
        config(['auth.email_verification' => false]);
        $user = $this->member();

        $this->requestChange($user, 'new@example.com');

        $user->refresh();
        $this->assertSame('old@example.com', $user->email);
        $this->assertSame('new@example.com', $user->pending_email);
        $this->assertNotNull($user->pending_email_token);
        $this->assertSame(64, strlen($user->pending_email_token));
    }

    public function test_email_is_normalized_and_stored_token_is_a_hash(): void
    {
        $user = $this->member();

        $token = $this->requestChange($user, '  New@Example.COM ');

        $user->refresh();
        $this->assertSame('new@example.com', $user->pending_email);
        $this->assertNotSame($token, $user->pending_email_token);
        $this->assertSame(hash('sha256', $token), $user->pending_email_token);
    }

    public function test_current_password_is_required_and_checked(): void
    {
        $user = $this->member();
        Notification::fake();

        $this->actingAs($user)->post(route('account.email.request'), ['new_email' => 'new@example.com'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($user)->post(route('account.email.request'), ['new_email' => 'new@example.com', 'current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');

        $this->assertNull($user->fresh()->pending_email);
        Notification::assertNothingSent();
    }

    public function test_invalid_duplicate_current_and_pending_emails_are_rejected(): void
    {
        $user = $this->member();
        User::factory()->create(['email' => 'taken@example.com']);
        User::factory()->create(['email' => 'other@example.com', 'pending_email' => 'reserved@example.com']);
        Notification::fake();

        foreach (['not-an-email', '', 'taken@example.com', 'OLD@example.com', 'reserved@example.com'] as $bad) {
            $this->actingAs($user)->post(route('account.email.request'), ['new_email' => $bad, 'current_password' => 'password'])
                ->assertSessionHasErrors('new_email');
        }

        $this->assertNull($user->fresh()->pending_email);
        Notification::assertNothingSent();
    }

    public function test_a_failed_send_keeps_the_pending_change_and_can_be_resent(): void
    {
        $user = $this->member();
        $this->failMail();

        $this->actingAs($user)->post(route('account.email.request'), ['new_email' => 'new@example.com', 'current_password' => 'password'])
            ->assertSessionHas('warning');

        $this->assertSame('new@example.com', $user->fresh()->pending_email);
        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_profile_page_shows_pending_status(): void
    {
        $user = $this->member();
        $this->requestChange($user);

        $this->actingAs($user)->get(route('account.profile.edit'))
            ->assertSee('Verification pending')->assertSee('new@example.com')->assertSee('Resend link to new address');
    }

    // ---- Verification ----

    public function test_successful_verification_swaps_email_and_notifies_old_address(): void
    {
        config(['auth.email_verification' => false]);
        $user = $this->member(['email_verified_at' => null]);
        $token = $this->requestChange($user);

        Notification::fake();
        $this->actingAs($user)->get(route('account.email.confirm', $token))
            ->assertRedirect(route('account.profile.edit'))->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('new@example.com', $user->email);
        $this->assertNull($user->pending_email);
        $this->assertNull($user->pending_email_token);
        $this->assertNotNull($user->email_verified_at);
        Notification::assertSentOnDemand(EmailChangeCompletedNotification::class, fn ($n, $c, AnonymousNotifiable $to) => $to->routes['mail'] === 'old@example.com');
    }

    public function test_token_cannot_be_reused(): void
    {
        $user = $this->member();
        $token = $this->requestChange($user);

        $this->actingAs($user)->get(route('account.email.confirm', $token))->assertSessionHas('success');
        $this->actingAs($user)->get(route('account.email.confirm', $token))->assertSessionHas('danger');
        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = $this->member();
        $this->requestChange($user);

        $this->actingAs($user)->get(route('account.email.confirm', str_repeat('z', 64)))->assertSessionHas('danger');
        $this->actingAs($user)->get('/account/email/confirm/short')->assertNotFound();
        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->member();
        $token = $this->requestChange($user);

        $this->travel(EmailChangeService::LINK_MINUTES + 1)->minutes();

        $this->actingAs($user)->get(route('account.email.confirm', $token))
            ->assertSessionHas('danger', fn ($m) => str_contains($m, 'expired'));
        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_resend_and_new_requests_supersede_earlier_links(): void
    {
        $user = $this->member();
        $first = $this->requestChange($user, 'first@example.com');
        $second = $this->requestChange($user, 'second@example.com');

        $this->actingAs($user)->get(route('account.email.confirm', $first))->assertSessionHas('danger');
        $this->assertSame('old@example.com', $user->fresh()->email);

        Notification::fake();
        $this->actingAs($user->fresh())->post(route('account.email.resend'))->assertSessionHas('success');
        $this->actingAs($user->fresh())->get(route('account.email.confirm', $second))->assertSessionHas('danger');
        $this->assertSame('second@example.com', $user->fresh()->pending_email);
    }

    public function test_another_member_cannot_confirm_someone_elses_change(): void
    {
        $owner = $this->member();
        $token = $this->requestChange($owner);
        $attacker = User::factory()->create(['email' => 'attacker@example.com']);

        $this->actingAs($attacker)->get(route('account.email.confirm', $token))->assertSessionHas('danger');

        $this->assertSame('attacker@example.com', $attacker->fresh()->email);
        $this->assertSame('old@example.com', $owner->fresh()->email);
        $this->assertSame('new@example.com', $owner->fresh()->pending_email);
    }

    public function test_confirmation_fails_if_address_was_taken_meanwhile(): void
    {
        $user = $this->member();
        $token = $this->requestChange($user);
        User::factory()->create(['email' => 'new@example.com']);

        $this->actingAs($user)->get(route('account.email.confirm', $token))->assertSessionHas('danger');

        $user->refresh();
        $this->assertSame('old@example.com', $user->email);
        $this->assertNull($user->pending_email);
    }

    public function test_unique_index_race_is_handled_gracefully(): void
    {
        $user = $this->member();
        $token = $this->requestChange($user);

        // Simulate losing the race at the database level: a competing row appears between check and update.
        DB::listen(function ($query) {
            static $done = false;
            if (! $done && str_starts_with($query->sql, 'update "users" set "email"')) {
                $done = true;
                DB::table('users')->insert([
                    'name' => 'Racer', 'email' => 'new@example.com', 'password' => 'x', 'usertype' => 'User',
                    'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        $this->actingAs($user)->get(route('account.email.confirm', $token))->assertSessionHas('danger');

        $this->assertSame('old@example.com', $user->fresh()->email);
    }

    public function test_confirmation_works_when_completion_mail_fails(): void
    {
        $user = $this->member();
        $token = $this->requestChange($user);
        $this->failMail();

        $this->actingAs($user)->get(route('account.email.confirm', $token))->assertSessionHas('success');
        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_old_email_still_logs_in_while_pending_and_new_email_after(): void
    {
        $user = $this->member();
        $token = $this->requestChange($user);

        auth()->logout();
        $this->post(route('member.login.store'), ['email' => 'new@example.com', 'password' => 'password'])->assertSessionHasErrors();
        $this->post(route('member.login.store'), ['email' => 'old@example.com', 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);

        $this->get(route('account.email.confirm', $token));
        auth()->logout();
        $this->post(route('member.login.store'), ['email' => 'new@example.com', 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_existing_email_verification_link_is_unaffected(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user)->get($url)->assertRedirect();
        $this->assertNotNull($user->fresh()->email_verified_at);
    }
}
