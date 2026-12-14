<?php

namespace App\Services\Payments\Paddle;

use Carbon\CarbonImmutable;
use Throwable;

/** Conversions for Paddle payload values (minor-unit amount strings, RFC 3339 timestamps). */
final class PaddleFormat
{
    /** Paddle amounts are strings of the smallest currency unit ("2900" = $29.00). */
    public static function minor(mixed $value): ?int
    {
        return is_string($value) && ctype_digit($value) ? (int) $value : null;
    }

    public static function decimal(int $minor): string
    {
        return number_format($minor / 100, 2, '.', '');
    }

    public static function expectedMinor(string|float|int $decimal): int
    {
        return (int) round((float) $decimal * 100);
    }

    /** Paddle sends UTC; Eloquent stores whatever clock the instance carries, so convert to the app timezone. */
    public static function time(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }
}
