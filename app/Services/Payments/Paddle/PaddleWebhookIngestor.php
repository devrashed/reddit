<?php

namespace App\Services\Payments\Paddle;

use App\Models\PaddleWebhookEvent;
use App\Services\Payments\Paddle\Exceptions\PaddleWebhookRejectedException;
use Carbon\Carbon;
use GuzzleHttp\Psr7\Request as Psr7Request;
use Illuminate\Database\UniqueConstraintViolationException;
use Paddle\SDK\Notifications\Secret;
use Paddle\SDK\Notifications\Verifier;
use Throwable;

/**
 * Phase 4A boundary: authenticate a Paddle delivery and persist it. Nothing here touches checkouts,
 * subscriptions, payments or access. Stored events keep status "received" (processed_at null,
 * attempts 0) until the Phase 4B processor picks them up.
 */
class PaddleWebhookIngestor
{
    public const STATUS_RECEIVED = 'received';

    private const MAX_BODY_BYTES = 1_048_576;

    public function __construct(private readonly PaddleConfig $config) {}

    /**
     * @return PaddleWebhookEvent|null the newly stored event, or null when it was already stored (duplicate delivery)
     *
     * @throws PaddleWebhookRejectedException delivery must be refused
     * @throws Exceptions\PaddleConfigurationException webhook environment/secret is not usable
     */
    public function ingest(string $rawBody, ?string $signatureHeader): ?PaddleWebhookEvent
    {
        // Resolve configuration first so a misconfigured server answers 5xx (Paddle retries) instead of 4xx.
        $secret = $this->config->webhookSecret();
        $tolerance = $this->config->webhookToleranceSeconds();

        if (strlen($rawBody) > self::MAX_BODY_BYTES) {
            throw new PaddleWebhookRejectedException('payload_too_large', 413);
        }

        if ($signatureHeader === null || trim($signatureHeader) === '') {
            throw new PaddleWebhookRejectedException('signature_missing', 403);
        }

        if (! $this->signatureIsValid($rawBody, $signatureHeader, $secret, $tolerance)) {
            throw new PaddleWebhookRejectedException('signature_invalid', 403);
        }

        // Only authenticated bodies are parsed.
        $payload = json_decode($rawBody, true);
        $eventId = is_array($payload) ? ($payload['event_id'] ?? null) : null;
        $eventType = is_array($payload) ? ($payload['event_type'] ?? null) : null;

        if (
            ! is_array($payload)
            || ! is_string($eventId) || ! preg_match('/^evt_[A-Za-z0-9]{1,60}$/', $eventId)
            || ! is_string($eventType) || ! preg_match('/^[a-z_]+(\.[a-z_]+)+$/', $eventType) || strlen($eventType) > 80
        ) {
            throw new PaddleWebhookRejectedException('payload_malformed', 400);
        }

        try {
            $event = PaddleWebhookEvent::query()->create([
                'provider_event_id' => $eventId,
                'event_type' => $eventType,
                'occurred_at' => $this->parseTime($payload['occurred_at'] ?? null),
                'received_at' => now(),
                'status' => self::STATUS_RECEIVED,
                'attempts' => 0,
                'payload' => $payload,
            ]);
        } catch (UniqueConstraintViolationException) {
            // The unique index on provider_event_id is the arbiter, so concurrent duplicates land here too.
            return null;
        }

        return $event;
    }

    private function signatureIsValid(string $rawBody, string $header, string $secret, int $tolerance): bool
    {
        try {
            $request = new Psr7Request('POST', 'https://paddle.invalid/', ['Paddle-Signature' => $header], $rawBody);

            return (new Verifier($tolerance))->verify($request, new Secret($secret));
        } catch (Throwable) {
            // The SDK parser throws on unknown header keys; any parse problem is simply an invalid signature.
            return false;
        }
    }

    private function parseTime(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            // Paddle sends UTC; store in the app timezone like every other timestamp column.
            return Carbon::parse($value)->setTimezone(config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }
}
