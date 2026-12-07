<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Prevent accidental test runs against the development MySQL database.
     */
    protected function setUpTraits()
    {
        if (config('database.default') !== 'sqlite') {
            throw new RuntimeException(
                'Tests must run against SQLite. Run php artisan config:clear before php artisan test.'
            );
        }

        parent::setUpTraits();
    }
}
