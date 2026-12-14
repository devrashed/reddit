<?php

namespace App\Services\Subscriptions;

use App\Models\Subscription;
use App\Models\SubscriptionNotificationLog;
use App\Models\User;
use App\Notifications\AdminNewSubscriptionRequestNotification;
use App\Notifications\SubscriptionExpiredNotification;
use App\Notifications\SubscriptionExpiringNotification;
use App\Notifications\SubscriptionRequestReceivedNotification;
use App\Notifications\SubscriptionStatusNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends subscription emails. Failures are logged and never interrupt the subscription operation.
 * Deactivated members receive no subscription emails; their subscription data is not touched.
 */
class SubscriptionNotifier
{
    /**
     * Reminder thresholds in days before expiry. Smallest first.
     *
     * @var list<int>
     */
    public const REMINDER_DAYS = [1, 3, 7];

    public const EXPIRED = 'expired';

    /**
     * An unsent claim older than this is treated as abandoned (crashed process) and may be re-claimed.
     */
    public const STALE_CLAIM_MINUTES = 15;

    public function requestSubmitted(Subscription $subscription): void
    {
        $subscription->loadMissing('user', 'package');

        if ($this->memberCanBeEmailed($subscription)) {
            $this->safely($subscription, 'request_received', fn () => $subscription->user->notify(
                new SubscriptionRequestReceivedNotification($subscription)
            ));
        }

        $admins = User::query()->role('admin')->where('is_active', true)->get()
            ->filter(fn (User $user): bool => $user->isAdministrator());

        if ($admins->isEmpty()) {
            Log::warning('No active administrator available to receive the subscription request alert.', [
                'subscription_id' => $subscription->getKey(),
            ]);
        }

        foreach ($admins as $admin) {
            $this->safely($subscription, 'admin_alert', fn () => $admin->notify(
                new AdminNewSubscriptionRequestNotification($subscription)
            ));
        }
    }

    public function statusChanged(Subscription $subscription, string $event): void
    {
        $subscription->loadMissing('user', 'package');

        if (! $this->memberCanBeEmailed($subscription)) {
            return;
        }

        $this->safely($subscription, $event, fn () => $subscription->user->notify(
            new SubscriptionStatusNotification($subscription, $event)
        ));
    }

    /**
     * Send at most one reminder per subscription and expiry date, for the closest threshold only.
     * A missed cron run therefore never causes a burst of 7/3/1-day emails. The threshold only selects
     * and de-duplicates; the email wording is computed from the real expiry time.
     *
     * @return int number of reminders actually sent
     */
    public function sendExpiryReminders(): int
    {
        $sent = 0;
        $horizon = now()->addDays(max(self::REMINDER_DAYS));

        Subscription::query()
            ->currentlyActive()
            // Paddle subscriptions renew themselves; their expires_at is the provider period plus grace, so an
            // "expires soon" reminder would only confuse a paying customer.
            ->where('payment_provider', 'manual')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $horizon)
            ->with('user', 'package')
            ->each(function (Subscription $subscription) use (&$sent): void {
                $days = $this->reminderThreshold($subscription);

                // Skipped without a claim, so a member reactivated before expiry still gets reminders.
                if ($days === null || ! $this->memberCanBeEmailed($subscription)) {
                    return;
                }

                if ($this->sendOnce(
                    $subscription,
                    'expiry_reminder_'.$days,
                    fn () => $subscription->user->notify(new SubscriptionExpiringNotification($subscription, $days))
                )) {
                    $sent++;
                }
            });

        return $sent;
    }

    /**
     * Notify a subscription that has just transitioned to expired (once per expiry date).
     */
    public function expired(Subscription $subscription): bool
    {
        $subscription->loadMissing('user', 'package');

        if (! $this->memberCanBeEmailed($subscription)) {
            return false;
        }

        return $this->sendOnce($subscription, self::EXPIRED, fn () => $subscription->user->notify(
            new SubscriptionExpiredNotification($subscription)
        ));
    }

    private function memberCanBeEmailed(Subscription $subscription): bool
    {
        return $subscription->user !== null && $subscription->user->is_active;
    }

    private function reminderThreshold(Subscription $subscription): ?int
    {
        foreach (self::REMINDER_DAYS as $days) {
            if ($subscription->expires_at->lte(now()->addDays($days))) {
                return $days;
            }
        }

        return null;
    }

    /**
     * Claim (subscription, type, expiry date), send, then mark sent.
     *
     * - The unique key lets exactly one process insert the claim. Others skip.
     * - A claim never marked sent for STALE_CLAIM_MINUTES is abandoned; one process can take it over with
     *   an atomic compare-and-swap on the old claim time, so two recoveries cannot both win.
     * - Marking sent or releasing the claim only affects rows still carrying this process's token, so a
     *   slow process can never mark or delete a claim that another process took over.
     * - A failed delivery releases the claim, so the next run retries and nothing is recorded as sent.
     */
    private function sendOnce(Subscription $subscription, string $type, callable $send): bool
    {
        $key = [
            'subscription_id' => $subscription->getKey(),
            'notification_type' => $type,
            'expiry_date' => $subscription->expires_at->format('Y-m-d H:i:s'),
        ];
        $token = (string) Str::uuid();

        try {
            if (! $this->claim($key, $token)) {
                return false;
            }
        } catch (Throwable $exception) {
            $this->logFailure('error', 'Subscription notification claim failed.', $subscription, $type, $exception);

            return false;
        }

        $owned = SubscriptionNotificationLog::query()->where($key)->where('claim_token', $token);

        if ($this->safely($subscription, $type, $send)) {
            if ((clone $owned)->whereNull('sent_at')->update(['sent_at' => now(), 'updated_at' => now()]) === 0) {
                Log::warning('Subscription notification claim was taken over before it was marked sent.', [
                    'subscription_id' => $subscription->getKey(),
                    'type' => $type,
                ]);
            }

            return true;
        }

        $owned->whereNull('sent_at')->delete();

        return false;
    }

    /**
     * @param  array<string, mixed>  $key
     */
    private function claim(array $key, string $token): bool
    {
        try {
            SubscriptionNotificationLog::query()->create($key + [
                'claim_token' => $token,
                'claimed_at' => now(),
            ]);

            return true;
        } catch (QueryException $exception) {
            if (! $this->isDuplicateKey($exception)) {
                throw $exception;
            }
        }

        $staleBefore = now()->subMinutes(self::STALE_CLAIM_MINUTES);

        return SubscriptionNotificationLog::query()
            ->where($key)
            ->whereNull('sent_at')
            ->where(fn ($query) => $query->whereNull('claimed_at')->orWhere('claimed_at', '<', $staleBefore))
            ->update(['claim_token' => $token, 'claimed_at' => now(), 'updated_at' => now()]) === 1;
    }

    private function isDuplicateKey(QueryException $exception): bool
    {
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);

        // MySQL/MariaDB 1062, PostgreSQL 23505, SQLite message. Foreign-key and other errors are NOT duplicates.
        return in_array($driverCode, [1062, 23505], true)
            || str_contains($exception->getMessage(), 'UNIQUE constraint failed');
    }

    private function safely(Subscription $subscription, string $type, callable $send): bool
    {
        try {
            $send();

            return true;
        } catch (Throwable $exception) {
            $this->logFailure('warning', 'Subscription notification failed.', $subscription, $type, $exception);

            return false;
        }
    }

    private function logFailure(string $level, string $message, Subscription $subscription, string $type, Throwable $exception): void
    {
        Log::{$level}($message, [
            'subscription_id' => $subscription->getKey(),
            'type' => $type,
            'exception' => $exception::class,
            'message' => $this->sanitize($exception->getMessage()),
        ]);
    }

    /**
     * Keep the useful part of an error without credentials or personal data.
     */
    private function sanitize(string $message): string
    {
        $message = preg_replace('#//[^/\s@]+@#', '//[redacted]@', $message) ?? $message;
        $message = preg_replace('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', '[email]', $message) ?? $message;
        $message = preg_replace('/(password|passwd|secret|token|api[_-]?key)\s*[=:]\s*\S+/i', '$1=[redacted]', $message) ?? $message;

        return Str::limit($message, 300);
    }
}
