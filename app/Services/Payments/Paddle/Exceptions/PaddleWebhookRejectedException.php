<?php

namespace App\Services\Payments\Paddle\Exceptions;

use RuntimeException;

/**
 * A webhook delivery that must not be stored. $reason is a short machine code that is safe to log;
 * it never contains payload or header content.
 */
class PaddleWebhookRejectedException extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly int $status)
    {
        parent::__construct($reason);
    }
}
