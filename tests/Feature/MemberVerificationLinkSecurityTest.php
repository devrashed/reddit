<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MemberVerificationLinkSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function link(User $user, ?string $email = null, $expires = null, ?int $id = null): string
    {
        return URL::temporarySignedRoute('verification.verify', $expires ?? now()->addMinutes(60), [
            'id' => $id ?? $user->getKey(),
            'hash' => sha1($email ?? $user->email),
        ]);
    }

    private function setPending(User $user, string $email, string $token): void
    {
        $user->forceFill([
            'pending_email' => $email,
            'pending_email_token' => hash('sha256', $token),
            'pending_email_expires_at' => now()->addHour(),
        ])->save();
    }

    public function test_guests_can_verify_with_a_valid_signed_link(): void
    {
        $user = User::factory()->unverified()->create();

        $this->get($this->link($user))
            ->assertRedirect(route('register', ['tab' => 'login']))
            ->assertSessionHas('success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertGuest();
    }

    public function test_expired_links_are_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $url = $this->link($user);

        $this->travel(61)->minutes();

        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_notification_link_uses_the_configured_expiry_and_is_valid_until_then(): void
    {
        config(['auth.verification.expire' => 60]);
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->post(route('verification.send'));

        $url = null;
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $n) use ($user, &$url) {
            $url = $n->toMail($user)->actionUrl;

            return true;
        });

        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertEqualsWithDelta(now()->addMinutes(60)->timestamp, (int) $query['expires'], 5);

        $this->travel(59)->minutes();
        $this->actingAs($user)->get($url)->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_tampered_signature_hash_and_id_are_rejected(): void
    {
        $user = User::factory()->unverified()->create();
        $url = $this->link($user);

        $this->actingAs($user)->get($url.'x')->assertForbidden();
        $this->actingAs($user)->get(str_replace(sha1($user->email), sha1('other@example.com'), $url))->assertForbidden();
        $this->actingAs($user)->get(str_replace('/verify-email/'.$user->id.'/', '/verify-email/'.($user->id + 1).'/', $url))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_one_member_cannot_verify_another_members_email(): void
    {
        $victim = User::factory()->unverified()->create();
        $attacker = User::factory()->unverified()->create();

        // Victim's valid link opened by the attacker's session.
        $this->actingAs($attacker)->get($this->link($victim))->assertForbidden();
        // Attacker signs a link for the victim's id using the attacker's own email hash.
        $this->actingAs($attacker)->get($this->link($attacker, null, null, $victim->id))->assertForbidden();

        $this->assertFalse($victim->fresh()->hasVerifiedEmail());
        $this->assertFalse($attacker->fresh()->hasVerifiedEmail());
    }

    public function test_already_verified_accounts_are_handled_gracefully(): void
    {
        $user = User::factory()->create();
        $verifiedAt = $user->email_verified_at;

        $this->actingAs($user)->get($this->link($user))->assertRedirect(route('dashboard'));
        $this->assertEquals($verifiedAt, $user->fresh()->email_verified_at);
    }

    public function test_verification_links_follow_the_email_after_a_phase_1_change(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'old@example.com']);
        $token = str_repeat('b', 64);
        $this->setPending($user, 'new@example.com', $token);
        $oldLink = $this->link($user);

        $this->actingAs($user)->get(route('account.email.confirm', $token))->assertSessionHas('success');
        $user->refresh();

        // The change itself verified the new primary email; links for the old address are dead.
        $this->assertTrue($user->hasVerifiedEmail());
        $this->actingAs($user)->get($oldLink)->assertForbidden(); // old-address link is dead
        $this->assertSame('new@example.com', $user->fresh()->email);

        $user->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($user->fresh())->get($oldLink)->assertForbidden();
        $this->actingAs($user->fresh())->get($this->link($user, 'new@example.com'))->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    // ---- Phase 1 compatibility ----

    #[DataProvider('toggleStates')]
    public function test_pending_email_confirmation_is_mandatory_in_both_toggle_states(bool $enforced): void
    {
        config(['auth.email_verification' => $enforced]);
        $user = User::factory()->create(['email' => 'old@example.com']);
        Notification::fake();

        $this->actingAs($user)->post(route('account.email.request'), ['new_email' => 'new@example.com', 'current_password' => 'password']);

        $user->refresh();
        $this->assertSame('old@example.com', $user->email);
        $this->assertSame('new@example.com', $user->pending_email);
        $this->assertTrue($user->hasVerifiedEmail()); // primary stays verified; pending is never treated as verified
    }

    /** @return list<array{0: bool}> */
    public static function toggleStates(): array
    {
        return [[true], [false]];
    }

    public function test_pending_and_primary_verification_are_independent(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'old@example.com']);
        $token = str_repeat('c', 64);
        $this->setPending($user, 'new@example.com', $token);

        // Verifying the primary address leaves the pending change untouched...
        $this->actingAs($user)->get($this->link($user))->assertRedirect();
        $user->refresh();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame('new@example.com', $user->pending_email);
        $this->assertSame('old@example.com', $user->email);

        // ...a link built for the pending address cannot verify the primary one...
        $user->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($user->fresh())->get($this->link($user, 'new@example.com'))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        // ...and the pending token is still what completes the change.
        $this->actingAs($user->fresh())->get(route('account.email.confirm', $token))->assertSessionHas('success');
        $this->assertSame('new@example.com', $user->fresh()->email);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_primary_resend_does_not_touch_the_pending_token(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->setPending($user, 'new@example.com', str_repeat('d', 64));
        $hash = $user->pending_email_token;

        $this->actingAs($user->fresh())->post(route('verification.send'))->assertSessionHas('success');

        $this->assertSame($hash, $user->fresh()->pending_email_token);
    }

    public function test_registration_with_enforcement_signs_in_and_keeps_the_email_unverified(): void
    {
        config(['auth.email_verification' => true]);
        Notification::fake();

        $this->post(route('register'), [
            'name' => 'New Member', 'email' => 'new-member@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('billing'));

        $member = User::where('email', 'new-member@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($member);
        $this->assertFalse($member->hasVerifiedEmail());
        Notification::assertSentTo($member, VerifyEmail::class);
    }
}
