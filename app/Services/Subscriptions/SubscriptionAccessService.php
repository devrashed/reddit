<?php

namespace App\Services\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\User;

class SubscriptionAccessService
{
    public function __construct(private SubscriptionService $subscriptions) {}

    /**
     * Build the single source of truth for a user's subscription access.
     *
     * Paid access needs ALL of: an active account, a verified email address and
     * a currently active subscription. This is independent of AUTH_EMAIL_VERIFICATION.
     */
    public function for(User $user): SubscriptionAccess
    {
        $current = $this->subscriptions->currentActiveFor($user);
        $upcoming = $this->subscriptions->upcomingFor($user);
        $pending = $this->subscriptions->pendingFor($user);

        $latest = Subscription::query()
            ->where('user_id', $user->id)
            ->with('package')
            ->latest('id')
            ->first();

        $display = $current ?? $upcoming ?? $pending ?? $latest;

        if ($current !== null || $upcoming !== null) {
            $status = SubscriptionStatus::Active;
        } elseif ($pending !== null) {
            $status = SubscriptionStatus::Pending;
        } else {
            $status = $latest?->status;
        }

        $package = $display?->package;
        $features = $package?->features ?? [];

        $emailVerified = $user->hasVerifiedEmail();
        $hasAccess = $current !== null && $emailVerified && (bool) $user->is_active;

        $remainingDays = null;

        if ($current?->expires_at !== null) {
            $remainingDays = max(
                0,
                (int) ceil(now()->diffInSeconds($current->expires_at, false) / 86400)
            );
        }

        $startsInDays = null;

        if ($upcoming?->starts_at !== null) {
            $startsInDays = max(
                0,
                (int) ceil(now()->diffInSeconds($upcoming->starts_at, false) / 86400)
            );
        }

        return new SubscriptionAccess(
            current: $current,
            upcoming: $upcoming,
            pending: $pending,
            latest: $latest,
            display: $display,
            status: $status,
            hasAccess: $hasAccess,
            package: $package,
            features: $features,
            remainingDays: $remainingDays,
            startsInDays: $startsInDays,
            message: $current !== null && ! $emailVerified
                ? 'Verify your email address to unlock your subscription.'
                : $this->message($current, $upcoming, $pending, $latest),
            canRequestNew: $current === null && $upcoming === null && $pending === null,
            emailVerified: $emailVerified,
        );
    }

    private function message(
        ?Subscription $current,
        ?Subscription $upcoming,
        ?Subscription $pending,
        ?Subscription $latest
    ): ?string {
        if ($current === null && $upcoming !== null) {
            return 'Your subscription starts on '.$upcoming->starts_at?->format('d M Y, H:i').'.';
        }

        if ($pending !== null) {
            return 'Your subscription request is awaiting Admin approval.';
        }

        if ($current !== null || $latest === null) {
            return null;
        }

        return match ($latest->status) {
            SubscriptionStatus::Expired => 'Your subscription has expired. Please contact the administrator to renew your access.',
            SubscriptionStatus::Cancelled => 'Your subscription was cancelled. Please contact the administrator if you want to restore access.',
            SubscriptionStatus::Rejected => 'Your subscription request was rejected. Please contact the administrator for details.',
            default => null,
        };
    }
}
