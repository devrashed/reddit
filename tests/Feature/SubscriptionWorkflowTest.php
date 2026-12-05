<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionService;
use Carbon\CarbonImmutable;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class SubscriptionWorkflowTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    public function test_members_can_submit_a_pending_subscription_request(): void
    {
        $user = User::factory()->create();
        $package = $this->package('starter');

        $this->actingAs($user)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => $package->id])
            ->assertRedirect(route('account.show'))
            ->assertSessionHas('success');

        $subscription = Subscription::query()->firstOrFail();

        $this->assertSame($user->id, $subscription->user_id);
        $this->assertSame($package->id, $subscription->package_id);
        $this->assertSame(SubscriptionStatus::Pending, $subscription->status);
        $this->assertNull($subscription->starts_at);
        $this->assertNull($subscription->expires_at);
        $this->assertNull($subscription->activated_at);
    }

    public function test_selecting_a_package_does_not_activate_or_mark_it_paid(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => $this->package('lifetime')->id]);

        $this->assertSame(0, Subscription::query()->active()->count());
        $this->assertSame(1, Subscription::query()->pending()->count());
    }

    public function test_members_can_select_the_lifetime_package(): void
    {
        $user = User::factory()->create();
        $lifetime = $this->package('lifetime');

        $this->actingAs($user)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => $lifetime->id])
            ->assertRedirect(route('account.show'))
            ->assertSessionHas('success');

        $subscription = Subscription::query()->sole();

        $this->assertSame($lifetime->id, $subscription->package_id);
        $this->assertSame(SubscriptionStatus::Pending, $subscription->status);
        $this->assertSame(0, Subscription::query()->active()->count());
    }

    public function test_package_prices_cannot_be_changed_through_subscription_requests(): void
    {
        $user = User::factory()->create();
        $package = $this->package('starter');
        $originalPrice = $package->price;

        $this->actingAs($user)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), [
                'package_id' => $package->id,
                'price' => 1,
                'billing_type' => 'one_time',
                'name' => 'Tampered Package',
            ])
            ->assertRedirect(route('account.show'));

        $this->assertSame($originalPrice, $package->fresh()->price);
        $this->assertSame('Starter', $package->fresh()->name);
        $this->assertSame(1, Subscription::query()->count());
    }

    public function test_inactive_packages_cannot_be_requested(): void
    {
        $user = User::factory()->create();
        $package = $this->package('starter');
        $package->forceFill(['is_active' => false])->save();

        $this->actingAs($user)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => $package->id])
            ->assertSessionHasErrors('package_id');

        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_members_cannot_have_two_open_subscription_requests(): void
    {
        $user = User::factory()->create();

        Subscription::factory()->for($user)->create(['package_id' => $this->package('starter')->id]);

        $this->actingAs($user)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => $this->package('lifetime')->id])
            ->assertRedirect(route('account.show'))
            ->assertSessionHasErrors('package_id');

        $this->assertSame(1, Subscription::query()->count());
    }

    public function test_members_with_an_active_subscription_cannot_request_another(): void
    {
        $user = User::factory()->create();
        $this->activeSubscription($user);

        $this->actingAs($user)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => $this->package('lifetime')->id])
            ->assertSessionHasErrors('package_id');

        $this->assertSame(1, Subscription::query()->count());
    }

    public function test_admins_can_activate_a_pending_request_with_an_optional_note(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create();
        $package = $this->package('starter');
        $subscription = Subscription::factory()->for($user)->create(['package_id' => $package->id]);

        $this->actingAs($admin)
            ->post(route('admin.subscriptions.activate', $subscription), [
                'admin_note' => 'Payment verified by bank transfer.',
                'payment_confirmed' => '1',
            ])
            ->assertRedirect(route('admin.subscriptions.show', $subscription))
            ->assertSessionHas('success');

        $subscription->refresh();

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertNotNull($subscription->starts_at);
        $this->assertSame(30, (int) $subscription->starts_at->diffInDays($subscription->expires_at));
        $this->assertNotNull($subscription->activated_at);
        $this->assertSame($admin->id, $subscription->activated_by);
        $this->assertSame('Payment verified by bank transfer.', $subscription->admin_note);
    }

    public function test_activation_requires_manual_payment_confirmation(): void
    {
        $admin = $this->adminUser();
        $subscription = Subscription::factory()->create(['package_id' => $this->package('starter')->id]);

        $this->actingAs($admin)
            ->from(route('admin.subscriptions.show', $subscription))
            ->post(route('admin.subscriptions.activate', $subscription), [
                'admin_note' => 'Attempted without confirmation.',
            ])
            ->assertRedirect(route('admin.subscriptions.show', $subscription))
            ->assertSessionHasErrors('payment_confirmed');

        $this->assertSame(SubscriptionStatus::Pending, $subscription->fresh()->status);
    }

    public function test_admins_can_set_the_activation_date_and_starter_expiry_is_calculated(): void
    {
        $admin = $this->adminUser();
        $subscription = Subscription::factory()->create(['package_id' => $this->package('starter')->id]);
        $activationDate = '2026-01-15T09:30';

        $this->actingAs($admin)->post(route('admin.subscriptions.activate', $subscription), [
            'activation_date' => $activationDate,
            'admin_note' => 'Activation date set by admin.',
            'payment_confirmed' => '1',
        ])->assertSessionHas('success');

        $subscription->refresh();

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue(
            $subscription->starts_at->equalTo(CarbonImmutable::parse($activationDate, config('app.timezone')))
        );
        $this->assertTrue(
            $subscription->expires_at->equalTo(
                CarbonImmutable::parse($activationDate, config('app.timezone'))->addDays(30)
            )
        );
        $this->assertNotNull($subscription->activated_at);
    }

    public function test_lifetime_activation_keeps_expiration_null_for_a_chosen_activation_date(): void
    {
        $admin = $this->adminUser();
        $subscription = Subscription::factory()->create(['package_id' => $this->package('lifetime')->id]);
        $activationDate = '2026-02-01T12:00';

        $this->actingAs($admin)->post(route('admin.subscriptions.activate', $subscription), [
            'activation_date' => $activationDate,
            'payment_confirmed' => '1',
        ])->assertSessionHas('success');

        $subscription->refresh();

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue(
            $subscription->starts_at->equalTo(CarbonImmutable::parse($activationDate, config('app.timezone')))
        );
        $this->assertNull($subscription->expires_at);
        $this->assertTrue($subscription->isLifetime());
    }

    public function test_a_future_activation_date_does_not_grant_workspace_access_until_it_starts(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->actingAs($admin)->post(route('admin.subscriptions.activate', $subscription), [
            'activation_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'payment_confirmed' => '1',
        ])->assertSessionHas('success');

        $this->actingAs($user)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('scheduled');

        $this->actingAs($user)
            ->get(route('member.workspace'))
            ->assertRedirect(route('account.show'));

        $this->travel(3)->days();

        $this->actingAs($user)
            ->get(route('member.workspace'))
            ->assertOk()
            ->assertSee('Member workspace');

        $this->travelBack();
    }

    public function test_admins_can_view_all_registered_users(): void
    {
        $admin = $this->adminUser(['name' => 'Admin User']);
        $member = User::factory()->create([
            'name' => 'Registered Member',
            'email' => 'registered@example.com',
        ]);
        Subscription::factory()->for($member)->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Registered users')
            ->assertSee('Registered Member')
            ->assertSee('registered@example.com')
            ->assertSee('Admin User')
            ->assertSee('Administrator')
            ->assertSee('Member')
            ->assertSee('Starter')
            ->assertSee('Pending');
    }

    public function test_non_admins_cannot_perform_any_subscription_admin_action(): void
    {
        $member = User::factory()->create();
        $pending = Subscription::factory()->for($member)->create([
            'package_id' => $this->package('lifetime')->id,
        ]);
        $active = Subscription::factory()->for($member)->create([
            'package_id' => $this->package('starter')->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
            'activated_at' => now(),
        ]);

        $this->actingAs($member);

        $this->post(route('admin.subscriptions.activate', $pending), ['payment_confirmed' => '1'])
            ->assertForbidden();
        $this->post(route('admin.subscriptions.reject', $pending))->assertForbidden();
        $this->post(route('admin.subscriptions.cancel', $active))->assertForbidden();
        $this->post(route('admin.subscriptions.renew', $active), ['payment_confirmed' => '1'])
            ->assertForbidden();
        $this->post(route('admin.subscriptions.expire'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.subscriptions.index'))->assertForbidden();

        $this->assertSame(SubscriptionStatus::Pending, $pending->fresh()->status);
        $this->assertSame(SubscriptionStatus::Active, $active->fresh()->status);
        $this->assertSame(1, Subscription::query()->active()->count());
    }

    public function test_non_admins_cannot_view_registered_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_non_admins_cannot_activate_subscriptions(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->actingAs($user)
            ->post(route('admin.subscriptions.activate', $subscription), [
                'payment_confirmed' => '1',
            ])
            ->assertForbidden();

        $this->assertSame(SubscriptionStatus::Pending, $subscription->fresh()->status);
    }

    public function test_subscription_activation_service_rejects_non_admin_actors(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->expectException(AuthorizationException::class);

        app(SubscriptionService::class)->activate($subscription, $user);
    }

    public function test_activation_rejects_an_invalid_activation_date(): void
    {
        $admin = $this->adminUser();
        $subscription = Subscription::factory()->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.subscriptions.show', $subscription))
            ->post(route('admin.subscriptions.activate', $subscription), [
                'activation_date' => 'not-a-date',
                'payment_confirmed' => '1',
            ])
            ->assertSessionHasErrors('activation_date');

        $this->assertSame(SubscriptionStatus::Pending, $subscription->fresh()->status);
    }

    public function test_admins_can_reject_a_pending_request_with_a_note(): void
    {
        $admin = $this->adminUser();
        $subscription = Subscription::factory()->create(['package_id' => $this->package('starter')->id]);

        $this->actingAs($admin)->post(route('admin.subscriptions.reject', $subscription), [
            'admin_note' => 'Payment could not be verified.',
        ])->assertRedirect(route('admin.subscriptions.show', $subscription));

        $subscription->refresh();

        $this->assertSame(SubscriptionStatus::Rejected, $subscription->status);
        $this->assertSame('Payment could not be verified.', $subscription->admin_note);
        $this->assertNull($subscription->starts_at);
    }

    public function test_admins_can_cancel_an_active_subscription(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create();
        $subscription = $this->activeSubscription($user);

        $this->actingAs($admin)->post(route('admin.subscriptions.cancel', $subscription), [
            'admin_note' => 'Cancelled after customer request.',
        ])->assertRedirect(route('admin.subscriptions.show', $subscription));

        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->fresh()->status);
        $this->assertSame('Cancelled after customer request.', $subscription->fresh()->admin_note);
    }

    public function test_cancelled_subscriptions_lose_workspace_access(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create();
        $subscription = $this->activeSubscription($user);

        $this->actingAs($admin)->post(route('admin.subscriptions.cancel', $subscription))->assertRedirect();

        $this->actingAs($user)
            ->get(route('member.workspace'))
            ->assertRedirect(route('account.show'))
            ->assertSessionHas('warning');

        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->fresh()->status);
    }

    public function test_members_can_cancel_their_own_pending_request(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->actingAs($user)
            ->from(route('account.show'))
            ->post(route('account.subscription.cancel', $subscription))
            ->assertRedirect(route('account.show'))
            ->assertSessionHas('success');

        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->fresh()->status);
        $this->assertSame('Cancelled by user.', $subscription->fresh()->admin_note);
    }

    public function test_members_cannot_cancel_someone_elses_request(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $subscription = Subscription::factory()->for($owner)->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->actingAs($other)
            ->post(route('account.subscription.cancel', $subscription))
            ->assertNotFound();

        $this->assertSame(SubscriptionStatus::Pending, $subscription->fresh()->status);
    }

    public function test_renewing_an_active_subscription_extends_from_the_current_expiry(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create();
        $expiresAt = now()->addDays(10);
        $subscription = $this->activeSubscription($user, expiresAt: $expiresAt);

        $this->actingAs($admin)->post(route('admin.subscriptions.renew', $subscription), [
            'admin_note' => 'Renewal verified.',
            'payment_confirmed' => '1',
        ])->assertSessionHas('success');

        $subscription->refresh();

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue($subscription->expires_at->greaterThan(now()->addDays(39)));
        $this->assertTrue($subscription->expires_at->lessThan(now()->addDays(41)));
        $this->assertSame('Renewal verified.', $subscription->admin_note);
    }

    public function test_renewing_an_expired_subscription_starts_a_new_period_from_now(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create();
        $subscription = $this->activeSubscription($user, expiresAt: now()->subDay());

        $this->actingAs($admin)->post(route('admin.subscriptions.renew', $subscription), [
            'payment_confirmed' => '1',
        ])->assertSessionHas('success');

        $subscription->refresh();

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue($subscription->starts_at->greaterThan(now()->subMinute()));
        $this->assertTrue($subscription->expires_at->between(now()->addDays(29), now()->addDays(31)));
    }

    public function test_lifetime_subscriptions_do_not_need_renewal(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->lifetime()->create([
            'package_id' => $this->package('lifetime')->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.subscriptions.show', $subscription))
            ->post(route('admin.subscriptions.renew', $subscription), ['payment_confirmed' => '1'])
            ->assertSessionHasErrors('subscription');
    }

    public function test_activation_fails_when_the_user_already_has_an_active_subscription(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create();
        $active = $this->activeSubscription($user);
        $pending = Subscription::factory()->for($user)->create([
            'package_id' => $this->package('lifetime')->id,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.subscriptions.show', $pending))
            ->post(route('admin.subscriptions.activate', $pending), ['payment_confirmed' => '1'])
            ->assertSessionHasErrors('subscription');

        $this->assertSame(SubscriptionStatus::Pending, $pending->fresh()->status);
        $this->assertSame(1, Subscription::query()->active()->count());
        $this->assertSame(SubscriptionStatus::Active, $active->fresh()->status);
    }

    public function test_admin_review_page_expires_an_overdue_subscription(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create();
        $subscription = $this->activeSubscription($user, expiresAt: now()->subDay());

        $this->actingAs($admin)
            ->get(route('admin.subscriptions.show', $subscription))
            ->assertOk()
            ->assertSee('Expired');

        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
    }

    public function test_overdue_subscriptions_are_expired_by_the_command(): void
    {
        $user = User::factory()->create();
        $subscription = $this->activeSubscription($user, expiresAt: now()->subDay());

        $this->artisan('subscriptions:expire-overdue')->assertExitCode(0);

        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
    }

    public function test_overdue_subscriptions_lose_workspace_access_and_are_marked_expired(): void
    {
        $user = User::factory()->create();
        $subscription = $this->activeSubscription($user, expiresAt: now()->subDay());

        $this->actingAs($user)
            ->get(route('member.workspace'))
            ->assertRedirect(route('account.show'))
            ->assertSessionHas('warning');

        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
    }

    public function test_active_subscribers_can_access_the_member_workspace(): void
    {
        $user = User::factory()->create(['name' => 'Active Member']);
        $this->activeSubscription($user);

        $this->actingAs($user)
            ->get(route('member.workspace'))
            ->assertOk()
            ->assertSee('Member workspace')
            ->assertSee('Active Member')
            ->assertSee('Starter');
    }

    public function test_pending_subscribers_cannot_access_the_member_workspace(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->create(['package_id' => $this->package('starter')->id]);

        $this->actingAs($user)
            ->get(route('member.workspace'))
            ->assertRedirect(route('account.show'))
            ->assertSessionHas('warning');
    }

    public function test_active_subscribers_are_redirected_to_the_dashboard_after_login(): void
    {
        $user = User::factory()->create(['email' => 'active@example.com']);
        $this->activeSubscription($user);

        $this->post(route('member.login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_admins_can_review_subscription_records(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create([
            'name' => 'Review Member',
            'email' => 'review@example.com',
        ]);
        $subscription = Subscription::factory()->for($user)->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.subscriptions.index'))
            ->assertOk()
            ->assertSee('Subscription records')
            ->assertSee('Review Member')
            ->assertSee('review@example.com')
            ->assertSee('Starter')
            ->assertSee('Pending');

        $this->actingAs($admin)
            ->get(route('admin.subscriptions.show', $subscription))
            ->assertOk()
            ->assertSee('Subscription review')
            ->assertSee('Approve and activate')
            ->assertSee('Reject request');
    }

    public function test_non_admins_cannot_access_subscription_administration(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.subscriptions.index'))
            ->assertForbidden();
    }

    private function package(string $slug): SubscriptionPackage
    {
        return SubscriptionPackage::query()->where('slug', $slug)->firstOrFail();
    }

    private function activeSubscription(
        User $user,
        string $slug = 'starter',
        mixed $expiresAt = null
    ): Subscription {
        $package = $this->package($slug);

        return Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => $expiresAt ?? now()->addDays(30),
            'activated_at' => now(),
        ]);
    }
}
