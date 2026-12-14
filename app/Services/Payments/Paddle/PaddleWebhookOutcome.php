<?php

namespace App\Services\Payments\Paddle;

/** What a handler decided about one stored webhook event. */
final class PaddleWebhookOutcome
{
    public const PROCESSED = 'processed';

    public const IGNORED = 'ignored';

    public const REVIEW = 'needs_review';

    public const DEFER = 'defer';

    private function __construct(public readonly string $kind, public readonly ?string $reason = null) {}

    public static function processed(): self
    {
        return new self(self::PROCESSED);
    }

    /** Event type we deliberately do not act on. */
    public static function ignored(): self
    {
        return new self(self::IGNORED);
    }

    /** Valid but inconsistent/unmatched: a human must look. Never retried. $reason is a safe code. */
    public static function review(string $reason): self
    {
        return new self(self::REVIEW, $reason);
    }

    /** Not applicable yet (e.g. subscription not activated locally): retry later, then escalate to review. */
    public static function defer(string $reason): self
    {
        return new self(self::DEFER, $reason);
    }
}
