<?php

namespace App\Exceptions;

use RuntimeException;

class CommentCollectionException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly bool $retryable = false,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
    }
}
