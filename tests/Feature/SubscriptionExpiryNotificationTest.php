<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionNotificationLog;
use App\Models\SubscriptionPackage;
use App\Notifications\SubscriptionExpiredNotification;
use App\Notifications\SubscriptionExpiringNotification;
use App\Notifications\SubscriptionStatusNotification;
use App\Services\Subscriptions\SubscriptionService;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\Concerns\FakesFailingMail;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class SubscriptionExpiryNotificationTest extends TestCase
{
    use FakesFailingMail;
    use InteractsWithAdmins;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
        Notification::fake();
        $this->travelTo(now()->startOfSecond());
    }

    public function test_reminders_are_sent_at_the_7_3_and_1_day_thresholds(): void
    {
        $subscription = $this->activeExpiringIn(6);

        $this->runReminders();
        $this->assertReminderDays($subscription, [7]);

        $this->travel(3)->days(); // 3 days left
        $this->runReminders();
        $this->assertReminderDays($subscription, [7, 3]);

        $this->travel(2)->days(); // 1 day left
        $this->runReminders();
        $this->assertReminderDays($subscription, [7, 3, 1]);

        $this->assertSame(3, SubscriptionNotificationLog::query()->whereNotNull('sent_at')->count());
    }

    public function test_a_late_cron_run_sends_only_the_closest_reminder(): void
    {
        $subscription = $this->activeExpiringIn(0.5);

        $this->runReminders();

        $this->assertReminderDays($subscription, [1]);
    }

    public function test_the_same_reminder_is_never_sent_twice(): void
    {
        $subscription = $this->activeExpiringIn(6);

        $this->runReminders();
        $this->runReminders();
        $this->travel(2)->hours();
        $this->runReminders();

        $this->assertReminderDays($subscription, [7]);
        $this->assertSame(1, SubscriptionNotificationLog::query()->count());
    }

    public function test_subscriptions_outside_the_window_or_without_expiry_get_no_reminder(): void
    {
        $this->activeExpiringIn(20);
        $lifetime = Subscription::factory()->active()->create([
            'package_id' => $this->package('lifetime')->id,
            'expires_at' => null,
        ]);

        $this->runReminders();

        Notification::assertNothingSent();
        $this->assertSame(0, SubscriptionNotificationLog::query()->where('subscription_id', $lifetime->id)->count());
    }

    public function test_only_active_subscriptions_receive_reminders(): void
    {
        foreach ([SubscriptionStatus::Pending, SubscriptionStatus::Cancelled, SubscriptionStatus::Rejected, SubscriptionStatus::Expired] as $status) {
            Subscription::factory()->create([
                'package_id' => $this->package('starter')->id,
                'status' => $status,
                'starts_at' => now()->subDays(20),
                'expires_at' => now()->addDays(2),
            ]);
        }

        $this->runReminders();

        Notification::assertNothingSent();
    }

    public function test_renewal_with_a_new_expiry_date_starts_a_new_reminder_cycle(): void
    {
        $admin = $this->adminUser();
        $subscription = $this->activeExpiringIn(2);

        $this->runReminders();
        $this->assertReminderDays($subscription, [3]);

        app(SubscriptionService::class)->renew($subscription, $admin);
        $subscription->refresh();

        $this->travelTo($subscription->expires_at->copy()->subDays(2));
        $this->runReminders();

        $this->assertReminderDays($subscription, [3, 3]);
        $this->assertSame(2, SubscriptionNotificationLog::query()->where('notification_type', 'expiry_reminder_3')->count());
    }

    public function test_failed_reminder_is_not_recorded_as_sent_and_is_retried(): void
    {
        $subscription = $this->activeExpiringIn(2);
        $fake = $this->failMail();

        $this->artisan('subscriptions:send-expiry-reminders')->expectsOutput('0 expiry reminder(s) sent.')->assertSuccessful();

        $this->assertGreaterThan(0, $fake->attempts);
        $this->assertSame(0, SubscriptionNotificationLog::query()->count());

        Notification::fake();
        $this->runReminders();

        $this->assertReminderDays($subscription, [3]);
        $this->assertNotNull(SubscriptionNotificationLog::query()->sole()->sent_at);
    }

    public function test_the_unique_key_rejects_a_duplicate_tracking_row(): void
    {
        $subscription = $this->activeExpiringIn(2);
        $row = [
            'subscription_id' => $subscription->id,
            'notification_type' => 'expiry_reminder_3',
            'expiry_date' => $subscription->expires_at,
        ];

        SubscriptionNotificationLog::query()->create($row);

        $this->expectException(QueryException::class);
        SubscriptionNotificationLog::query()->create($row);
    }

    public function test_overdue_subscriptions_are_expired_and_notified_exactly_once(): void
    {
        $subscription = $this->overdueSubscription();
        $service = app(SubscriptionService::class);

        $this->assertSame(1, $service->expireOverdue());
        $this->assertSame(0, $service->expireOverdue());
        $this->artisan('subscriptions:expire-overdue')->assertSuccessful();

        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
        Notification::assertSentToTimes($subscription->user, SubscriptionExpiredNotification::class, 1);
        $this->assertSame(1, SubscriptionNotificationLog::query()->where('notification_type', 'expired')->count());
    }

    public function test_already_expired_subscriptions_are_not_notified_again(): void
    {
        Subscription::factory()->expired()->create(['package_id' => $this->package('starter')->id]);

        app(SubscriptionService::class)->expireOverdue();

        Notification::assertNothingSent();
    }

    public function test_per_user_expiry_only_notifies_that_user(): void
    {
        $mine = $this->overdueSubscription();
        $other = $this->overdueSubscription();

        app(SubscriptionService::class)->expireOverdueForUser($mine->user);

        Notification::assertSentTo($mine->user, SubscriptionExpiredNotification::class);
        Notification::assertNotSentTo($other->user, SubscriptionExpiredNotification::class);
        $this->assertSame(SubscriptionStatus::Active, $other->fresh()->status);
    }

    public function test_expired_email_waits_for_the_surrounding_transaction_to_commit(): void
    {
        $subscription = $this->overdueSubscription();

        DB::transaction(function (): void {
            app(SubscriptionService::class)->expireOverdue();
            Notification::assertNothingSent();
        });

        Notification::assertSentTo($subscription->user, SubscriptionExpiredNotification::class);
    }

    public function test_expired_email_is_not_sent_when_the_surrounding_transaction_rolls_back(): void
    {
        $subscription = $this->overdueSubscription();

        try {
            DB::transaction(function (): void {
                app(SubscriptionService::class)->expireOverdue();

                throw new RuntimeException('rollback');
            });
        } catch (RuntimeException) {
        }

        Notification::assertNothingSent();
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
        $this->assertSame(0, SubscriptionNotificationLog::query()->count());
    }

    public function test_renewing_an_overdue_subscription_sends_renewed_but_not_expired(): void
    {
        $admin = $this->adminUser();
        $subscription = $this->overdueSubscription();

        app(SubscriptionService::class)->renew($subscription, $admin);

        Notification::assertSentTo($subscription->user, SubscriptionStatusNotification::class);
        Notification::assertNotSentTo($subscription->user, SubscriptionExpiredNotification::class);
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
    }

    public function test_expired_email_failure_does_not_break_expiry_and_is_not_recorded(): void
    {
        $subscription = $this->overdueSubscription();
        $fake = $this->failMail();

        $this->assertSame(1, app(SubscriptionService::class)->expireOverdue());

        $this->assertGreaterThan(0, $fake->attempts);
        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
        $this->assertSame(0, SubscriptionNotificationLog::query()->count());
    }

    public function test_the_reminder_command_is_registered_in_the_scheduler(): void
    {
        $commands = collect(app(Schedule::class)->events())->pluck('command')->implode("\n");

        $this->assertStringContainsString('subscriptions:send-expiry-reminders', $commands);
        $this->assertStringContainsString('subscriptions:expire-overdue', $commands);
    }

    public function test_the_command_reports_how_many_reminders_were_sent(): void
    {
        $this->activeExpiringIn(2);
        $this->activeExpiringIn(6);

        $this->artisan('subscriptions:send-expiry-reminders')
            ->expectsOutput('2 expiry reminder(s) sent.')
            ->assertSuccessful();
    }

    private function runReminders(): void
    {
        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();
    }

    /**
     * @param  list<int>  $expected
     */
    private function assertReminderDays(Subscription $subscription, array $expected): void
    {
        $sent = Notification::sent($subscription->user, SubscriptionExpiringNotification::class)
            ->map(fn (SubscriptionExpiringNotification $n): int => $n->daysBefore)
            ->values()
            ->all();

        $this->assertSame($expected, $sent);
    }

    private function activeExpiringIn(float $days): Subscription
    {
        return Subscription::factory()->create([
            'package_id' => $this->package('starter')->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDays(25),
            'expires_at' => now()->addSeconds((int) ($days * 86400)),
            'activated_at' => now()->subDays(25),
        ]);
    }

    private function overdueSubscription(): Subscription
    {
        return Subscription::factory()->create([
            'package_id' => $this->package('starter')->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDays(40),
            'expires_at' => now()->subDay(),
            'activated_at' => now()->subDays(40),
        ]);
    }

    private function package(string $slug): SubscriptionPackage
    {
        return SubscriptionPackage::query()->where('slug', $slug)->firstOrFail();
    }
}
