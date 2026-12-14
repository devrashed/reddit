<?php

namespace App\Services\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Notifications\SubscriptionStatusNotification;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function request(User $user, SubscriptionPackage $package): Subscription
    {
        $result = DB::transaction(function () use ($user, $package): Subscription {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());

            $this->expireOverdueForUser($lockedUser);

            if (! $package->is_active) {
                throw ValidationException::withMessages([
                    'package_id' => 'The selected package is not available.',
                ]);
            }

            $hasOpenSubscription = Subscription::query()
                ->where('user_id', $lockedUser->id)
                ->whereIn('status', [SubscriptionStatus::Pending->value, SubscriptionStatus::Active->value])
                ->exists();

            if ($hasOpenSubscription) {
                throw ValidationException::withMessages([
                    'package_id' => 'You already have a pending or active subscription.',
                ]);
            }

            $hasCardCheckout = SubscriptionCheckout::query()
                ->where('user_id', $lockedUser->id)
                ->blockingNewRequests()
                ->exists();

            if ($hasCardCheckout) {
                throw ValidationException::withMessages([
                    'package_id' => 'You have an online payment in progress. Please finish it from the Billing page first.',
                ]);
            }

            return $lockedUser->subscriptions()->create([
                'package_id' => $package->id,
                'status' => SubscriptionStatus::Pending,
            ]);
        });

        app(SubscriptionNotifier::class)->requestSubmitted($result);

        return $result;
    }

    public function activate(
        Subscription $subscription,
        User $admin,
        ?string $note = null,
        ?CarbonInterface $startsAt = null
    ): Subscription {
        if (! $admin->isAdministrator()) {
            throw new AuthorizationException('Administrator access is required.');
        }

        $result = DB::transaction(function () use ($subscription, $admin, $note, $startsAt): Subscription {
            $locked = Subscription::query()->lockForUpdate()->findOrFail($subscription->getKey());
            $user = User::query()->lockForUpdate()->findOrFail($locked->user_id);

            $this->expireOverdueForUser($user);
            $locked->refresh();

            if ($locked->status !== SubscriptionStatus::Pending) {
                throw ValidationException::withMessages([
                    'subscription' => 'Only pending subscription requests can be activated.',
                ]);
            }

            if ($this->hasAnotherActiveSubscription($user, $locked)) {
                throw ValidationException::withMessages([
                    'subscription' => 'This user already has an active subscription.',
                ]);
            }

            $activatedAt = now();
            $startsAt = $startsAt !== null
                ? CarbonImmutable::createFromInterface($startsAt)
                : CarbonImmutable::instance($activatedAt);

            $locked->forceFill([
                'status' => SubscriptionStatus::Active,
                'starts_at' => $startsAt,
                'expires_at' => $locked->package->expiresAtFrom($startsAt),
                'activated_at' => $activatedAt,
                'activated_by' => $admin->id,
                'admin_note' => $note,
                'package_snapshot' => $locked->package->toSnapshot(),
            ])->save();

            return $locked->refresh();
        });

        app(SubscriptionNotifier::class)->statusChanged($result, SubscriptionStatusNotification::APPROVED);

        return $result;
    }

    public function reject(Subscription $subscription, ?string $note = null): Subscription
    {
        $result = DB::transaction(function () use ($subscription, $note): Subscription {
            $locked = Subscription::query()->lockForUpdate()->findOrFail($subscription->getKey());

            if ($locked->status !== SubscriptionStatus::Pending) {
                throw ValidationException::withMessages([
                    'subscription' => 'Only pending subscription requests can be rejected.',
                ]);
            }

            $locked->forceFill([
                'status' => SubscriptionStatus::Rejected,
                'admin_note' => $note,
            ])->save();

            return $locked->refresh();
        });

        app(SubscriptionNotifier::class)->statusChanged($result, SubscriptionStatusNotification::REJECTED);

        return $result;
    }

    public function cancel(Subscription $subscription, ?string $note = null): Subscription
    {
        $result = DB::transaction(function () use ($subscription, $note): Subscription {
            $locked = Subscription::query()->lockForUpdate()->findOrFail($subscription->getKey());

            if (! in_array($locked->status, [SubscriptionStatus::Pending, SubscriptionStatus::Active], true)) {
                throw ValidationException::withMessages([
                    'subscription' => 'Only pending or active subscriptions can be cancelled.',
                ]);
            }

            $locked->forceFill([
                'status' => SubscriptionStatus::Cancelled,
                'admin_note' => $note,
            ])->save();

            return $locked->refresh();
        });

        app(SubscriptionNotifier::class)->statusChanged($result, SubscriptionStatusNotification::CANCELLED);

        return $result;
    }

    public function renew(Subscription $subscription, User $admin, ?string $note = null): Subscription
    {
        if (! $admin->isAdministrator()) {
            throw new AuthorizationException('Administrator access is required.');
        }

        $result = DB::transaction(function () use ($subscription, $admin, $note): Subscription {
            $locked = Subscription::query()->lockForUpdate()->findOrFail($subscription->getKey());
            $user = User::query()->lockForUpdate()->findOrFail($locked->user_id);

            $this->expireOverdueForUser($user);
            $locked->refresh();

            $package = $locked->package;

            if ($package->isLifetime() || $package->duration_days === null) {
                throw ValidationException::withMessages([
                    'subscription' => 'Lifetime subscriptions do not need renewal.',
                ]);
            }

            if (! in_array($locked->status, [SubscriptionStatus::Active, SubscriptionStatus::Expired], true)) {
                throw ValidationException::withMessages([
                    'subscription' => 'Only active or expired subscriptions can be renewed.',
                ]);
            }

            if ($this->hasAnotherActiveSubscription($user, $locked)) {
                throw ValidationException::withMessages([
                    'subscription' => 'This user already has another active subscription.',
                ]);
            }

            $now = now();
            $renewFromNow = $locked->status === SubscriptionStatus::Expired
                || $locked->expires_at === null
                || $locked->expires_at->isPast();

            $startsAt = $renewFromNow ? $now : ($locked->starts_at ?? $now);
            $base = $renewFromNow
                ? CarbonImmutable::instance($now)
                : CarbonImmutable::createFromInterface($locked->expires_at);

            $locked->forceFill([
                'status' => SubscriptionStatus::Active,
                'starts_at' => $startsAt,
                'expires_at' => $base->addDays($package->duration_days),
                'activated_at' => $now,
                'activated_by' => $admin->id,
                'admin_note' => $note,
            ])->save();

            return $locked->refresh();
        });

        app(SubscriptionNotifier::class)->statusChanged($result, SubscriptionStatusNotification::RENEWED);

        return $result;
    }

    public function expireOverdue(): int
    {
        return $this->expireOverdueUsing();
    }

    public function expireOverdueForUser(User $user): int
    {
        return $this->expireOverdueUsing($user);
    }

    private function expireOverdueUsing(?User $user = null): int
    {
        $overdue = fn () => Subscription::query()
            ->overdue()
            ->when($user !== null, fn ($query) => $query->where('user_id', $user->id));

        // Hot path (runs on page loads and logins): skip the transaction and row locks when nothing is overdue.
        if (! $overdue()->exists()) {
            return 0;
        }

        $ids = [];

        // Lock the overdue rows first so we know exactly which ones this call transitions.
        $count = DB::transaction(function () use ($overdue, &$ids): int {
            $ids = $overdue()
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            if ($ids === []) {
                return 0;
            }

            return Subscription::query()
                ->whereIn('id', $ids)
                ->where('status', SubscriptionStatus::Active->value)
                ->update([
                    'status' => SubscriptionStatus::Expired->value,
                    'updated_at' => now(),
                ]);
        });

        if ($ids !== []) {
            // Runs now, or after the outermost transaction commits when called inside one.
            DB::afterCommit(function () use ($ids): void {
                $notifier = app(SubscriptionNotifier::class);

                // Still-expired only: renew() expires first and then reactivates in the same transaction.
                Subscription::query()->with('user', 'package')->whereIn('id', $ids)
                    ->where('status', SubscriptionStatus::Expired->value)->get()
                    ->each(fn (Subscription $subscription) => $notifier->expired($subscription));
            });
        }

        return $count;
    }

    public function currentActiveFor(User $user): ?Subscription
    {
        $this->expireOverdueForUser($user);

        return Subscription::query()
            ->where('user_id', $user->id)
            ->currentlyActive()
            ->with('package')
            ->latest('id')
            ->first();
    }

    public function upcomingFor(User $user): ?Subscription
    {
        return Subscription::query()
            ->where('user_id', $user->id)
            ->upcoming()
            ->with('package')
            ->latest('id')
            ->first();
    }

    public function pendingFor(User $user): ?Subscription
    {
        return Subscription::query()
            ->where('user_id', $user->id)
            ->pending()
            ->with('package')
            ->latest('id')
            ->first();
    }

    private function hasAnotherActiveSubscription(User $user, Subscription $subscription): bool
    {
        return Subscription::query()
            ->where('user_id', $user->id)
            ->where('status', SubscriptionStatus::Active->value)
            ->whereKeyNot($subscription->getKey())
            ->exists();
    }
}
