<?php

namespace App\Enums;

enum SubscriptionBillingType: string
{
    case Monthly = 'monthly';
    case OneTime = 'one_time';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::OneTime => 'One-Time',
        };
    }

    public function priceSuffix(): string
    {
        return match ($this) {
            self::Monthly => '/ month',
            self::OneTime => 'one-time',
        };
    }

    public function isRecurring(): bool
    {
        return $this === self::Monthly;
    }
}
