<?php

namespace App\Services\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;

class SubscriptionAccess
{
    /**
     * @param  list<string>  $features
     */
    public function __construct(
        public readonly ?Subscription $current,
        public readonly ?Subscription $upcoming,
        public readonly ?Subscription $pending,
        public readonly ?Subscription $latest,
        public readonly ?Subscription $display,
        public readonly ?SubscriptionStatus $status,
        public readonly bool $hasAccess,
        public readonly ?SubscriptionPackage $package,
        public readonly array $features,
        public readonly ?int $remainingDays,
        public readonly ?int $startsInDays,
        public readonly ?string $message,
        public readonly bool $canRequestNew,
        public readonly bool $emailVerified = true,
    ) {}

    public function isActive(): bool
    {
        return $this->status === SubscriptionStatus::Active;
    }

    public function isPending(): bool
    {
        return $this->status === SubscriptionStatus::Pending;
    }

    public function isExpired(): bool
    {
        return $this->status === SubscriptionStatus::Expired;
    }

    public function statusLabel(): string
    {
        return $this->status?->label() ?? 'No subscription';
    }
}
