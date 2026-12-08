<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Notifications\AdminNewSubscriptionRequestNotification;
use App\Notifications\SubscriptionRequestReceivedNotification;
use App\Notifications\SubscriptionStatusNotification;
use App\Services\Subscriptions\SubscriptionService;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\FakesFailingMail;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class SubscriptionNotificationTest extends TestCase
{
    use FakesFailingMail;
    use InteractsWithAdmins;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
        Notification::fake();
    }

    public function test_request_notifies_the_member_and_every_active_administrator(): void
    {
        $adminA = $this->adminUser();
        $adminB = $this->adminUser();
        $inactiveAdmin = $this->adminUser(['is_active' => false]);
        $member = User::factory()->create();
        $otherMember = User::factory()->create();

        $this->actingAs($member)
            ->post(route('account.subscription.store'), ['package_id' => $this->package('starter')->id])
            ->assertSessionHas('success');

        Notification::assertSentTo($member, SubscriptionRequestReceivedNotification::class);
        Notification::assertSentTo([$adminA, $adminB], AdminNewSubscriptionRequestNotification::class);
        Notification::assertNotSentTo($inactiveAdmin, AdminNewSubscriptionRequestNotification::class);
        Notification::assertNotSentTo($otherMember, SubscriptionRequestReceivedNotification::class);
        Notification::assertNotSentTo($member, AdminNewSubscriptionRequestNotification::class);
    }

    public function test_failed_request_sends_nothing(): void
    {
        $this->adminUser();
        $member = User::factory()->create();
        Subscription::factory()->for($member)->create(['package_id' => $this->package('starter')->id]);

        try {
            app(SubscriptionService::class)->request($member, $this->package('lifetime'));
            $this->fail('Expected a validation error.');
        } catch (ValidationException) {
            Notification::assertNothingSent();
        }
    }

    public function test_approve_reject_cancel_and_renew_notify_only_the_member(): void
    {
        $admin = $this->adminUser();
        $service = app(SubscriptionService::class);
        $package = $this->package('starter');

        $member = User::factory()->create();
        $approved = $service->activate(Subscription::factory()->for($member)->create(['package_id' => $package->id]), $admin);
        $this->assertSentEvent($member, SubscriptionStatusNotification::APPROVED);

        $service->renew($approved, $admin);
        $this->assertSentEvent($member, SubscriptionStatusNotification::RENEWED);

        $service->cancel($approved->refresh(), 'x');
        $this->assertSentEvent($member, SubscriptionStatusNotification::CANCELLED);

        $other = User::factory()->create();
        $service->reject(Subscription::factory()->for($other)->create(['package_id' => $package->id]));
        $this->assertSentEvent($other, SubscriptionStatusNotification::REJECTED);

        Notification::assertNotSentTo($admin, SubscriptionStatusNotification::class);
    }

    public function test_invalid_transition_does_not_send_a_notification(): void
    {
        $admin = $this->adminUser();
        $subscription = Subscription::factory()->active()->create(['package_id' => $this->package('starter')->id]);

        try {
            app(SubscriptionService::class)->activate($subscription, $admin);
            $this->fail('Expected a validation error.');
        } catch (ValidationException) {
            Notification::assertNothingSent();
        }
    }

    public function test_mail_failure_does_not_interrupt_the_subscription_operation(): void
    {
        $fake = $this->failMail();

        $admin = $this->adminUser();
        $subscription = Subscription::factory()->create(['package_id' => $this->package('starter')->id]);

        $result = app(SubscriptionService::class)->activate($subscription, $admin);

        $this->assertSame(SubscriptionStatus::Active, $result->status);
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
        $this->assertGreaterThan(0, $fake->attempts);
    }

    public function test_repeating_a_transition_sends_exactly_one_email(): void
    {
        $admin = $this->adminUser();
        $subscription = Subscription::factory()->create(['package_id' => $this->package('starter')->id]);
        $service = app(SubscriptionService::class);

        $service->activate($subscription, $admin);

        try {
            $service->activate($subscription, $admin);
            $this->fail('Expected a validation error.');
        } catch (ValidationException) {
            Notification::assertSentToTimes($subscription->user, SubscriptionStatusNotification::class, 1);
        }
    }

    public function test_renewing_twice_sends_two_emails_because_each_renewal_extends_access(): void
    {
        $admin = $this->adminUser();
        $subscription = Subscription::factory()->active()->create(['package_id' => $this->package('starter')->id]);

        app(SubscriptionService::class)->renew($subscription, $admin);
        app(SubscriptionService::class)->renew($subscription->refresh(), $admin);

        Notification::assertSentToTimes($subscription->user, SubscriptionStatusNotification::class, 2);
    }

    public function test_member_cancelling_their_pending_request_through_the_route_sends_the_cancel_email(): void
    {
        $member = User::factory()->create();
        $subscription = Subscription::factory()->for($member)->create(['package_id' => $this->package('starter')->id]);

        $this->actingAs($member)
            ->post(route('account.subscription.cancel', $subscription))
            ->assertSessionHas('success');

        $this->assertSentEvent($member, SubscriptionStatusNotification::CANCELLED);
    }

    public function test_a_failing_member_email_does_not_stop_the_admin_alerts(): void
    {
        $admin = $this->adminUser();
        $member = User::factory()->create();
        $fake = $this->failMail(SubscriptionRequestReceivedNotification::class);

        $this->actingAs($member)
            ->post(route('account.subscription.store'), ['package_id' => $this->package('starter')->id])
            ->assertSessionHas('success');

        $this->assertSame(1, $fake->attempts);
        $fake->assertSentTo($admin, AdminNewSubscriptionRequestNotification::class);
    }

    public function test_rejected_cancelled_and_lifetime_emails_render_without_private_notes(): void
    {
        $member = User::factory()->create();
        $subscription = Subscription::factory()->active()->for($member)->create([
            'package_id' => $this->package('lifetime')->id,
            'expires_at' => null,
            'admin_note' => 'secret internal note',
        ])->load('package', 'user');

        foreach ([SubscriptionStatusNotification::REJECTED, SubscriptionStatusNotification::CANCELLED, SubscriptionStatusNotification::APPROVED] as $event) {
            $mail = (new SubscriptionStatusNotification($subscription, $event))->toMail($member);

            $this->assertStringNotContainsString('secret internal note', $mail->subject.' '.implode(' ', $mail->introLines));
        }

        $approved = (new SubscriptionStatusNotification($subscription, SubscriptionStatusNotification::APPROVED))->toMail($member);
        $this->assertStringContainsString('Lifetime, no expiry', implode(' ', $approved->introLines));
    }

    public function test_emails_render_expected_content_without_private_admin_notes(): void
    {
        $admin = $this->adminUser();
        $member = User::factory()->create(['name' => 'Mina']);
        $subscription = Subscription::factory()->active()->for($member)->create([
            'package_id' => $this->package('starter')->id,
            'admin_note' => 'secret internal note',
        ])->load('package', 'user');

        $mail = (new SubscriptionStatusNotification($subscription, SubscriptionStatusNotification::APPROVED))
            ->toMail($member);
        $text = $mail->subject.' '.implode(' ', $mail->introLines);

        $this->assertStringContainsString('Mina', $mail->greeting);
        $this->assertStringContainsString('Starter', $text);
        $this->assertStringNotContainsString('secret internal note', $text);

        $adminMail = (new AdminNewSubscriptionRequestNotification($subscription))->toMail($admin);
        $this->assertStringContainsString($member->email, implode(' ', $adminMail->introLines));
    }

    private function assertSentEvent(User $user, string $event): void
    {
        Notification::assertSentTo(
            $user,
            SubscriptionStatusNotification::class,
            fn (SubscriptionStatusNotification $n): bool => $n->event === $event
        );
    }

    private function package(string $slug): SubscriptionPackage
    {
        return SubscriptionPackage::query()->where('slug', $slug)->firstOrFail();
    }
}
