<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionNotificationLog;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Notifications\AdminNewSubscriptionRequestNotification;
use App\Notifications\SubscriptionExpiredNotification;
use App\Notifications\SubscriptionExpiringNotification;
use App\Notifications\SubscriptionRequestReceivedNotification;
use App\Notifications\SubscriptionStatusNotification;
use App\Services\Subscriptions\SubscriptionNotifier;
use App\Services\Subscriptions\SubscriptionService;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\Concerns\FakesFailingMail;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class SubscriptionNotificationReliabilityTest extends TestCase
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

    /**
     * @return array<string, array{int, string}>
     */
    public static function remainingProvider(): array
    {
        return [
            '30 minutes' => [30 * 60, 'less than 1 hour'],
            '1 hour' => [3600, 'about 1 hour'],
            '12 hours' => [12 * 3600, 'about 12 hours'],
            '23 hours' => [23 * 3600, 'about 23 hours'],
            '1 day' => [24 * 3600, 'about 1 day'],
            '2 days' => [2 * 86400, 'about 2 days'],
            '6 days' => [6 * 86400, 'about 6 days'],
        ];
    }

    #[DataProvider('remainingProvider')]
    public function test_reminder_wording_uses_the_real_remaining_time(int $seconds, string $expected): void
    {
        $subscription = $this->activeSubscription(now()->addSeconds($seconds));

        $mail = (new SubscriptionExpiringNotification($subscription, 3))->toMail($subscription->user);
        $text = $mail->subject.' | '.implode(' | ', $mail->introLines);

        $this->assertStringContainsString($expected, $mail->subject);
        $this->assertStringContainsString('Expires on: '.$subscription->expires_at->format('d M Y, H:i'), $text);
    }

    public function test_a_two_day_subscription_is_never_described_as_three_days(): void
    {
        $subscription = $this->activeSubscription(now()->addDays(2));

        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();

        $sent = Notification::sent($subscription->user, SubscriptionExpiringNotification::class)->sole();
        $this->assertSame(3, $sent->daysBefore); // threshold is still used for selection and dedupe
        $this->assertStringNotContainsString('3 days', $sent->toMail($subscription->user)->subject);
        $this->assertStringContainsString('about 2 days', $sent->toMail($subscription->user)->subject);
    }

    public function test_a_twelve_hour_subscription_gets_the_one_day_reminder_worded_in_hours(): void
    {
        $subscription = $this->activeSubscription(now()->addHours(12));

        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();

        $sent = Notification::sent($subscription->user, SubscriptionExpiringNotification::class)->sole();
        $this->assertSame(1, $sent->daysBefore);
        $this->assertStringContainsString('about 12 hours', $sent->toMail($subscription->user)->subject);
    }

    public function test_a_stale_unsent_claim_is_recovered_and_sent_once(): void
    {
        $subscription = $this->activeSubscription(now()->addDays(2));
        $this->plantClaim($subscription, 'expiry_reminder_3', claimedAt: now()->subMinutes(20), token: 'dead-process');

        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();
        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();

        Notification::assertSentToTimes($subscription->user, SubscriptionExpiringNotification::class, 1);
        $row = SubscriptionNotificationLog::query()->sole();
        $this->assertNotNull($row->sent_at);
        $this->assertNotSame('dead-process', $row->claim_token);
    }

    public function test_a_legacy_claim_without_a_claim_time_is_recovered(): void
    {
        $subscription = $this->activeSubscription(now()->addDays(2));
        $this->plantClaim($subscription, 'expiry_reminder_3', claimedAt: null, token: null);

        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();

        Notification::assertSentToTimes($subscription->user, SubscriptionExpiringNotification::class, 1);
    }

    public function test_a_fresh_claim_is_left_alone_so_a_running_process_is_not_duplicated(): void
    {
        $subscription = $this->activeSubscription(now()->addDays(2));
        $this->plantClaim($subscription, 'expiry_reminder_3', claimedAt: now()->subMinutes(5), token: 'running');

        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertSame('running', SubscriptionNotificationLog::query()->sole()->claim_token);
    }

    public function test_a_sent_notification_is_never_recovered_however_old(): void
    {
        $subscription = $this->activeSubscription(now()->addDays(2));
        $this->plantClaim($subscription, 'expiry_reminder_3', claimedAt: now()->subDays(3), token: 'done', sentAt: now()->subDays(3));

        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_only_one_of_two_competing_recoveries_wins_the_claim(): void
    {
        $subscription = $this->activeSubscription(now()->addDays(2));
        $this->plantClaim($subscription, 'expiry_reminder_3', claimedAt: now()->subMinutes(30), token: 'dead-process');
        $key = [
            'subscription_id' => $subscription->id,
            'notification_type' => 'expiry_reminder_3',
            'expiry_date' => $subscription->expires_at->format('Y-m-d H:i:s'),
        ];
        $claim = new ReflectionMethod(SubscriptionNotifier::class, 'claim');
        $notifier = app(SubscriptionNotifier::class);

        $this->assertTrue($claim->invoke($notifier, $key, 'process-a'));
        $this->assertFalse($claim->invoke($notifier, $key, 'process-b'));
        $this->assertSame('process-a', SubscriptionNotificationLog::query()->sole()->claim_token);
    }

    public function test_a_slow_process_cannot_mark_a_claim_that_another_process_took_over(): void
    {
        Log::spy();
        $subscription = $this->activeSubscription(now()->addDays(2));
        $fake = $this->hookMail(fn () => SubscriptionNotificationLog::query()->update([
            'claim_token' => 'other-process',
            'claimed_at' => now(),
        ]));

        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();

        $row = SubscriptionNotificationLog::query()->sole();
        $this->assertSame('other-process', $row->claim_token);
        $this->assertNull($row->sent_at);
        $fake->assertSentTo($subscription->user, SubscriptionExpiringNotification::class);
        Log::shouldHaveReceived('warning')->withArgs(
            fn (string $message): bool => str_contains($message, 'taken over')
        );
    }

    public function test_a_failing_slow_process_cannot_delete_another_processs_claim(): void
    {
        $this->activeSubscription(now()->addDays(2));
        $this->hookMail(fn () => SubscriptionNotificationLog::query()->update([
            'claim_token' => 'other-process',
            'claimed_at' => now(),
        ]), fail: true);

        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();

        $this->assertSame('other-process', SubscriptionNotificationLog::query()->sole()->claim_token);
    }

    public function test_a_failed_notification_is_retried_on_the_next_run(): void
    {
        $subscription = $this->activeSubscription(now()->addDays(2));
        $this->failMail();

        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();
        $this->assertSame(0, SubscriptionNotificationLog::query()->count());

        Notification::fake();
        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();

        Notification::assertSentToTimes($subscription->user, SubscriptionExpiringNotification::class, 1);
    }

    public function test_hourly_repetition_sends_each_reminder_once(): void
    {
        $subscription = $this->activeSubscription(now()->addDays(2));

        foreach (range(1, 6) as $unused) {
            $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();
            $this->travel(1)->hours();
        }

        Notification::assertSentToTimes($subscription->user, SubscriptionExpiringNotification::class, 1);
    }

    public function test_failure_logs_are_useful_but_contain_no_credentials_or_personal_data(): void
    {
        Log::spy();
        $subscription = $this->activeSubscription(now()->addDays(2));
        $this->failMail(message: 'Connection to smtp://mailer:s3cretPass@mail.test failed for jane@example.com password=abc123');

        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();

        Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context) use ($subscription): bool {
            $this->assertSame('Subscription notification failed.', $message);
            $this->assertSame($subscription->id, $context['subscription_id']);
            $this->assertSame('expiry_reminder_3', $context['type']);
            $this->assertSame(\RuntimeException::class, $context['exception']);
            $this->assertStringContainsString('failed for [email]', $context['message']);
            foreach (['s3cretPass', 'jane@example.com', 'abc123'] as $secret) {
                $this->assertStringNotContainsString($secret, $context['message']);
            }

            return true;
        })->once();
    }

    public function test_unexpected_database_errors_are_logged_and_do_not_interrupt_processing(): void
    {
        Log::spy();
        $subscription = $this->activeSubscription(now()->subMinute());
        $subscription->load('user', 'package');
        Subscription::query()->whereKey($subscription->id)->delete(); // tracking insert now violates the foreign key

        $sent = app(SubscriptionNotifier::class)->expired($subscription);

        $this->assertFalse($sent);
        Notification::assertNothingSent();
        Log::shouldHaveReceived('error')->withArgs(
            fn (string $message, array $context): bool => $message === 'Subscription notification claim failed.'
                && $context['subscription_id'] === $subscription->id
        )->once();
    }

    public function test_a_warning_is_logged_when_no_active_administrator_can_receive_the_alert(): void
    {
        Log::spy();
        $this->adminUser(['is_active' => false]);
        $member = User::factory()->create();

        app(SubscriptionService::class)->request($member, $this->package('starter'));

        Notification::assertSentTo($member, SubscriptionRequestReceivedNotification::class);
        Notification::assertNotSentTo(User::query()->role('admin')->get(), AdminNewSubscriptionRequestNotification::class);
        Log::shouldHaveReceived('warning')->withArgs(
            fn (string $message): bool => str_contains($message, 'No active administrator')
        )->once();
    }

    public function test_deactivated_members_receive_no_subscription_emails(): void
    {
        $admin = $this->adminUser();
        $member = User::factory()->create(['is_active' => false]);
        $service = app(SubscriptionService::class);

        $pending = $service->request($member, $this->package('starter'));
        $service->activate($pending, $admin);
        $service->renew($pending->refresh(), $admin);
        $service->cancel($pending->refresh());

        $reminder = $this->activeSubscription(now()->addDays(2), User::factory()->create(['is_active' => false]));
        $overdue = $this->activeSubscription(now()->subMinute(), User::factory()->create(['is_active' => false]));
        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();
        $service->expireOverdue();

        Notification::assertNotSentTo($member, SubscriptionRequestReceivedNotification::class);
        Notification::assertNotSentTo($member, SubscriptionStatusNotification::class);
        Notification::assertNotSentTo($reminder->user, SubscriptionExpiringNotification::class);
        Notification::assertNotSentTo($overdue->user, SubscriptionExpiredNotification::class);
        Notification::assertSentTo($admin, AdminNewSubscriptionRequestNotification::class);
        $this->assertSame(0, SubscriptionNotificationLog::query()->count());
        $this->assertSame(SubscriptionStatus::Expired, $overdue->fresh()->status); // expiry still happens by time
    }

    public function test_a_member_reactivated_before_expiry_still_gets_reminders(): void
    {
        $subscription = $this->activeSubscription(now()->addDays(2), User::factory()->create(['is_active' => false]));

        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();
        Notification::assertNothingSent();

        $subscription->user->update(['is_active' => true]);
        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();

        Notification::assertSentToTimes($subscription->user, SubscriptionExpiringNotification::class, 1);
    }

    public function test_deactivating_a_member_does_not_change_their_subscription(): void
    {
        $admin = $this->adminUser();
        $subscription = $this->activeSubscription(now()->addDays(10));
        $before = $subscription->only(['status', 'starts_at', 'expires_at', 'activated_at']);

        $this->actingAs($admin)
            ->patch(route('admin.users.status', $subscription->user), ['is_active' => 0])
            ->assertSessionHas('success');

        $after = $subscription->fresh();
        $this->assertFalse($subscription->user->fresh()->is_active);
        $this->assertEquals($before, $after->only(['status', 'starts_at', 'expires_at', 'activated_at']));
    }

    public function test_tracking_rows_are_deleted_with_their_subscription(): void
    {
        $subscription = $this->activeSubscription(now()->addDays(2));
        $this->artisan('subscriptions:send-expiry-reminders')->assertSuccessful();
        $this->assertSame(1, SubscriptionNotificationLog::query()->count());

        $subscription->delete();

        $this->assertSame(0, SubscriptionNotificationLog::query()->count());
    }

    public function test_the_tracking_migrations_roll_back_and_reapply_cleanly(): void
    {
        $create = require database_path('migrations/2026_12_06_100000_create_subscription_notifications_table.php');
        $claims = require database_path('migrations/2026_12_06_110000_add_claim_columns_to_subscription_notifications_table.php');

        $claims->down();
        $this->assertFalse(Schema::hasColumn('subscription_notifications', 'claim_token'));
        $this->assertFalse(Schema::hasColumn('subscription_notifications', 'claimed_at'));
        $this->assertTrue(Schema::hasColumn('subscription_notifications', 'sent_at'));

        $create->down();
        $this->assertFalse(Schema::hasTable('subscription_notifications'));
        $this->assertTrue(Schema::hasTable('subscriptions'));

        $create->up();
        $claims->up();
        $this->assertTrue(Schema::hasColumns('subscription_notifications', ['claim_token', 'claimed_at', 'sent_at']));
    }

    public function test_scheduled_tasks_run_hourly_with_a_ten_minute_overlap_lock(): void
    {
        $events = collect(app(Schedule::class)->events());

        foreach (['subscriptions:expire-overdue' => '0 * * * *', 'subscriptions:send-expiry-reminders' => '5 * * * *'] as $command => $expression) {
            $event = $events->first(fn ($event): bool => str_contains($event->command, $command));

            $this->assertNotNull($event, $command.' is not scheduled');
            $this->assertSame($expression, $event->expression);
            $this->assertTrue($event->withoutOverlapping);
            $this->assertSame(10, $event->expiresAt);
        }
    }

    public function test_expiry_skips_transactions_when_nothing_is_overdue_but_still_expires_when_something_is(): void
    {
        $transactions = 0;
        Event::listen(TransactionBeginning::class, function () use (&$transactions): void {
            $transactions++;
        });
        $service = app(SubscriptionService::class);
        $this->activeSubscription(now()->addDays(5));

        $this->assertSame(0, $service->expireOverdue());
        $this->assertSame(0, $transactions);

        $overdue = $this->activeSubscription(now()->subMinute());

        $this->assertSame(1, $service->expireOverdue());
        $this->assertGreaterThan(0, $transactions);
        $this->assertSame(SubscriptionStatus::Expired, $overdue->fresh()->status);
        Notification::assertSentTo($overdue->user, SubscriptionExpiredNotification::class);
    }

    public function test_expiry_inside_a_failed_transaction_still_leaves_no_trace(): void
    {
        $overdue = $this->activeSubscription(now()->subMinute());

        try {
            DB::transaction(function (): void {
                app(SubscriptionService::class)->expireOverdue();

                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException) {
        }

        Notification::assertNothingSent();
        $this->assertSame(SubscriptionStatus::Active, $overdue->fresh()->status);
    }

    private function activeSubscription(\DateTimeInterface $expiresAt, ?User $user = null): Subscription
    {
        return Subscription::factory()->create([
            'user_id' => ($user ?? User::factory()->create())->id,
            'package_id' => $this->package('starter')->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDays(25),
            'expires_at' => $expiresAt,
            'activated_at' => now()->subDays(25),
        ]);
    }

    private function plantClaim(
        Subscription $subscription,
        string $type,
        ?\DateTimeInterface $claimedAt,
        ?string $token,
        ?\DateTimeInterface $sentAt = null
    ): void {
        SubscriptionNotificationLog::query()->create([
            'subscription_id' => $subscription->id,
            'notification_type' => $type,
            'expiry_date' => $subscription->expires_at,
            'claim_token' => $token,
            'claimed_at' => $claimedAt,
            'sent_at' => $sentAt,
        ]);
    }

    private function package(string $slug): SubscriptionPackage
    {
        return SubscriptionPackage::query()->where('slug', $slug)->firstOrFail();
    }
}
