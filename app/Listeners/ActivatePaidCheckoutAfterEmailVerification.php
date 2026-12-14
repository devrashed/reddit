<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Subscriptions\PaddleActivationService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Design B': payment and email verification complete in either order. When verification finishes last,
 * activate whatever the user already paid for. Does nothing when there is no paid checkout, and never
 * lets a failure break email verification (the scheduled `paddle:process-webhooks` sweep retries it).
 */
class ActivatePaidCheckoutAfterEmailVerification
{
    public function __construct(private readonly PaddleActivationService $activation) {}

    public function handle(Verified $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        try {
            $this->activation->activatePaidCheckoutsFor($event->user);
        } catch (Throwable $exception) {
            Log::error('Activating a paid checkout after email verification failed.', [
                'user_id' => $event->user->getKey(),
                'exception' => $exception::class,
            ]);
        }
    }
}
