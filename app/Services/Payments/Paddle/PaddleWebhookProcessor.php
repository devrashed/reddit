<?php

namespace App\Services\Payments\Paddle;

use App\Models\PaddleWebhookEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Works through events stored by PaddleWebhookIngestor (status "received").
 *
 * Status flow: received -> processing -> processed | ignored | needs_review | failed
 *   - transient failure or "not applicable yet": back to received with next_attempt_at (backoff), attempts counted;
 *     after MAX_ATTEMPTS a failure becomes "failed" and a deferral becomes "needs_review".
 *   - a claim is an atomic UPDATE, so one event is never processed twice or concurrently; a crashed claim
 *     (status processing for STALE_CLAIM_MINUTES) is picked up again.
 * Events are never deleted.
 */
class PaddleWebhookProcessor
{
    public const MAX_ATTEMPTS = 8;

    private const STALE_CLAIM_MINUTES = 10;

    /** Minutes to wait after attempt N (index N-1); the last value repeats. */
    private const BACKOFF_MINUTES = [1, 5, 15, 60, 180, 360, 720];

    private const SUBSCRIPTION_EVENTS = [
        'subscription.created', 'subscription.activated', 'subscription.updated', 'subscription.canceled',
        'subscription.past_due', 'subscription.paused', 'subscription.resumed', 'subscription.trialing',
    ];

    public function __construct(
        private readonly PaddleTransactionEventHandler $transactions,
        private readonly PaddleLifecycleEventHandler $lifecycle
    ) {}

    /**
     * Process every due event, oldest first. Returns how many were claimed and run.
     */
    public function processDue(int $limit = 50): int
    {
        $ran = 0;

        $this->dueQuery()
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->each(function (PaddleWebhookEvent $event) use (&$ran): void {
                if ($this->process($event) !== null) {
                    $ran++;
                }
            });

        return $ran;
    }

    /**
     * @return string|null the status the event ended in, or null if it was not claimable (already done/in progress/not due)
     */
    public function process(PaddleWebhookEvent $event): ?string
    {
        if (! $this->claim($event)) {
            return null;
        }

        $event->refresh();

        try {
            $outcome = $this->route($event);
        } catch (Throwable $exception) {
            // Class name only: messages can carry SQL or identifiers.
            return $this->retryOrExhaust($event, $exception::class, 'failed');
        }

        return match ($outcome->kind) {
            PaddleWebhookOutcome::PROCESSED => $this->finish($event, 'processed', null, true),
            PaddleWebhookOutcome::IGNORED => $this->finish($event, 'ignored', null, true),
            PaddleWebhookOutcome::REVIEW => $this->review($event, (string) $outcome->reason),
            default => $this->retryOrExhaust($event, (string) $outcome->reason, 'needs_review'),
        };
    }

    private function route(PaddleWebhookEvent $event): PaddleWebhookOutcome
    {
        $payload = $event->payload;
        $occurredAt = CarbonImmutable::instance($event->occurred_at ?? $event->received_at ?? now());

        if (! is_array($payload)) {
            return PaddleWebhookOutcome::review('payload_unreadable');
        }

        $type = $event->event_type;

        return match (true) {
            $type === 'transaction.completed' => $this->transactions->handleCompleted($payload, $occurredAt),
            in_array($type, self::SUBSCRIPTION_EVENTS, true) => $this->lifecycle->handleSubscription($payload, $occurredAt),
            in_array($type, ['adjustment.created', 'adjustment.updated'], true) => $this->lifecycle->handleAdjustment($payload, $occurredAt),
            default => PaddleWebhookOutcome::ignored(),
        };
    }

    /** @return Builder<PaddleWebhookEvent> */
    private function dueQuery(): Builder
    {
        $now = now();

        return PaddleWebhookEvent::query()->where(function ($query) use ($now): void {
            $query->where(function ($query) use ($now): void {
                $query->where('status', PaddleWebhookIngestor::STATUS_RECEIVED)
                    ->where(fn ($query) => $query->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', $now));
            })->orWhere(function ($query) use ($now): void {
                $query->where('status', 'processing')
                    ->where('updated_at', '<', $now->copy()->subMinutes(self::STALE_CLAIM_MINUTES));
            });
        });
    }

    private function claim(PaddleWebhookEvent $event): bool
    {
        return $this->dueQuery()
            ->whereKey($event->getKey())
            ->update([
                'status' => 'processing',
                'attempts' => DB::raw('attempts + 1'),
                'updated_at' => now(),
            ]) === 1;
    }

    private function finish(PaddleWebhookEvent $event, string $status, ?string $error, bool $done): string
    {
        $event->forceFill([
            'status' => $status,
            'processed_at' => $done ? now() : null,
            'next_attempt_at' => null,
            'last_error' => $error,
        ])->save();

        return $status;
    }

    private function review(PaddleWebhookEvent $event, string $reason): string
    {
        // Reason codes only: no payload content or payment data in logs.
        Log::warning('Paddle webhook event needs review.', [
            'event_id' => $event->provider_event_id,
            'type' => $event->event_type,
            'reason' => $reason,
        ]);

        return $this->finish($event, 'needs_review', Str::limit($reason, 250, ''), false);
    }

    /**
     * @param  string  $exhaustedStatus  status once MAX_ATTEMPTS is used up ("failed" for errors, "needs_review" for deferrals)
     */
    private function retryOrExhaust(PaddleWebhookEvent $event, string $reason, string $exhaustedStatus): string
    {
        if ($event->attempts >= self::MAX_ATTEMPTS) {
            Log::error('Paddle webhook event gave up after repeated attempts.', [
                'event_id' => $event->provider_event_id,
                'type' => $event->event_type,
                'reason' => $reason,
            ]);

            return $this->finish($event, $exhaustedStatus, Str::limit($reason, 250, ''), false);
        }

        $wait = self::BACKOFF_MINUTES[min($event->attempts, count(self::BACKOFF_MINUTES)) - 1];

        $event->forceFill([
            'status' => PaddleWebhookIngestor::STATUS_RECEIVED,
            'next_attempt_at' => now()->addMinutes($wait),
            'last_error' => Str::limit($reason, 250, ''),
        ])->save();

        return PaddleWebhookIngestor::STATUS_RECEIVED;
    }
}
