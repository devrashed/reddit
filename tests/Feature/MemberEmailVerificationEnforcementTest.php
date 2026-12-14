<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\FakesFailingMail;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class MemberEmailVerificationEnforcementTest extends TestCase
{
    use FakesFailingMail, InteractsWithAdmins, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    /** @return list<array{0: string}> */
    public static function protectedRoutes(): array
    {
        return [['dashboard'], ['account.show'], ['account.password.edit'], ['member.workspace']];
    }

    /** @return list<array{0: string}> */
    public static function nonPaidRoutes(): array
    {
        return [['dashboard'], ['billing'], ['account.show'], ['account.password.edit']];
    }

    #[DataProvider('protectedRoutes')]
    public function test_unverified_members_are_redirected_to_the_notice_when_enforced(string $route): void
    {
        config(['auth.email_verification' => true]);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route($route))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('warning');
    }

    public function test_billing_stays_reachable_for_unverified_members_when_enforced(): void
    {
        config(['auth.email_verification' => true]);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('billing'))->assertOk();
    }

    #[DataProvider('nonPaidRoutes')]
    public function test_unverified_members_keep_non_paid_pages_when_not_enforced(string $route): void
    {
        config(['auth.email_verification' => false]);
        $user = User::factory()->unverified()->create();
        Subscription::factory()->for($user)->create([
            'package_id' => SubscriptionPackage::query()->firstOrFail()->id,
            'status' => 'active', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(),
        ]);

        $this->actingAs($user)->get(route($route))->assertOk();
    }

    public function test_paid_workspace_stays_locked_for_unverified_members_even_when_not_enforced(): void
    {
        config(['auth.email_verification' => false]);
        $user = User::factory()->unverified()->create();
        Subscription::factory()->for($user)->create([
            'package_id' => SubscriptionPackage::query()->firstOrFail()->id,
            'status' => 'active', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonth(),
        ]);

        $this->actingAs($user)->get(route('member.workspace'))
            ->assertRedirect(route('billing'))
            ->assertSessionHas('warning');
    }

    public function test_subscription_request_and_cancel_are_blocked_for_unverified_members(): void
    {
        config(['auth.email_verification' => true]);
        $user = User::factory()->unverified()->create();
        $package = SubscriptionPackage::query()->firstOrFail();

        $this->actingAs($user)->post(route('account.subscription.store'), ['package_id' => $package->id])
            ->assertRedirect(route('verification.notice'));
        $this->assertSame(0, $user->subscriptions()->count());
    }

    public function test_verified_members_are_not_blocked_when_enforced(): void
    {
        config(['auth.email_verification' => true]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $this->actingAs($user)->get(route('account.show'))->assertOk();
    }

    public function test_recovery_routes_stay_reachable_without_a_redirect_loop(): void
    {
        config(['auth.email_verification' => true]);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('verification.notice'))->assertOk()->assertDontSee(route('dashboard'));
        $this->actingAs($user)->get(route('account.profile.edit'))->assertOk()
            ->assertSee('Not verified')->assertSee('You must verify it to use the member area.');
        $this->actingAs($user)->post(route('logout'))->assertRedirect();
    }

    public function test_status_is_shown_even_when_not_enforced(): void
    {
        config(['auth.email_verification' => false]);
        $unverified = User::factory()->unverified()->create();
        $verified = User::factory()->create();

        $this->actingAs($unverified)->get(route('account.profile.edit'))
            ->assertSee('Not verified')->assertSee('Resend verification email')->assertSee('Verifying it helps keep your account secure.');
        $this->actingAs($verified)->get(route('account.profile.edit'))
            ->assertSee('Verified')->assertDontSee('Resend verification email')->assertDontSee('This email address is not verified');
    }

    public function test_administrators_are_not_affected_by_member_enforcement(): void
    {
        config(['auth.email_verification' => true]);
        $admin = $this->adminUser();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('billing'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_members_still_cannot_reach_admin_routes(): void
    {
        config(['auth.email_verification' => true]);

        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_resend_goes_to_the_own_primary_address_only(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['pending_email' => 'pending@example.com']);
        $other = User::factory()->unverified()->create();

        $this->actingAs($user)->post(route('verification.send'), ['email' => $other->email])->assertSessionHas('success');

        Notification::assertSentTo($user, VerifyEmail::class, fn ($n) => str_contains($n->toMail($user)->actionUrl, 'verify-email/'.$user->id.'/'.sha1($user->email)));
        Notification::assertNotSentTo($other, VerifyEmail::class);
        Notification::assertCount(1);
    }

    public function test_resend_is_rate_limited_separately_from_other_routes(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($user)->post(route('verification.send'))->assertSessionHas('success');
        }
        $this->actingAs($user)->post(route('verification.send'))->assertStatus(429);
    }

    public function test_resend_survives_a_mail_failure_without_leaking_details(): void
    {
        $user = User::factory()->unverified()->create();
        $this->failMail(message: 'SMTP secret-host-123 refused');

        $response = $this->actingAs($user)->post(route('verification.send'));

        $response->assertSessionHas('warning', fn ($m) => ! str_contains($m, 'secret-host-123'));
        $response->assertSessionMissing('success');
    }

    public function test_existing_sha1_verification_links_still_work_when_enforced(): void
    {
        config(['auth.email_verification' => true]);
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk();
    }

    public function test_confirming_an_email_change_verifies_an_unverified_member(): void
    {
        config(['auth.email_verification' => true]);
        $user = User::factory()->unverified()->create(['email' => 'old@example.com']);
        $token = str_repeat('a', 64);
        $user->forceFill(['pending_email' => 'new@example.com', 'pending_email_token' => hash('sha256', $token), 'pending_email_expires_at' => now()->addHour()])->save();

        $this->actingAs($user)->get(route('account.email.confirm', $token))->assertSessionHas('success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertSame('new@example.com', $user->fresh()->email);
    }
}
