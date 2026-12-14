<?php

namespace Tests\Feature\Payments;

use App\Models\PaddleWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\Concerns\InteractsWithPaddle;
use Tests\TestCase;

class PaddleWebhookIngestionTest extends TestCase
{
    use InteractsWithPaddle;
    use RefreshDatabase;

    private const SECRET = 'sandbox-webhook-secret';

    protected function setUp(): void
    {
        parent::setUp();

        $this->configurePaddle();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'event_id' => 'evt_01hv8x8x8x8x8x8x8x8x8x8x8x',
            'event_type' => 'transaction.completed',
            'occurred_at' => '2026-12-12T10:00:00.123456Z',
            'notification_id' => 'ntf_01hv8x8x8x8x8x8x8x8x8x8x8x',
            'data' => [
                'id' => 'txn_01hv8x8x8x8x8x8x8x8x8x8x8x',
                'status' => 'completed',
                'custom_data' => ['user_id' => '1', 'checkout_id' => '1'],
            ],
        ], $overrides);
    }

    /** Paddle format: "ts=<unix>;h1=<hmac_sha256('<ts>:<raw body>', secret)>". */
    private function sign(string $body, ?int $timestamp = null, string $secret = self::SECRET): string
    {
        $timestamp ??= time();

        return 'ts='.$timestamp.';h1='.hash_hmac('sha256', $timestamp.':'.$body, $secret);
    }

    private function deliver(string $body, ?string $signature = null)
    {
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];

        if ($signature !== null) {
            $server['HTTP_PADDLE_SIGNATURE'] = $signature;
        }

        return $this->call('POST', route('webhooks.paddle'), [], [], [], $server, $body);
    }

    private function deliverSigned(array $payload, ?int $timestamp = null)
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);

        return $this->deliver($body, $this->sign($body, $timestamp));
    }

    public function test_valid_sandbox_signature_is_accepted_and_stored(): void
    {
        $this->deliverSigned($this->payload())->assertOk()->assertJson(['status' => 'ok']);

        $event = PaddleWebhookEvent::query()->sole();

        $this->assertSame('evt_01hv8x8x8x8x8x8x8x8x8x8x8x', $event->provider_event_id);
        $this->assertSame('transaction.completed', $event->event_type);
        $this->assertSame('received', $event->status);
        $this->assertSame(0, $event->attempts);
        $this->assertNull($event->processed_at);
        $this->assertNull($event->next_attempt_at);
        $this->assertNotNull($event->received_at);
        $this->assertSame('2026-12-12 10:00:00', $event->occurred_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('txn_01hv8x8x8x8x8x8x8x8x8x8x8x', $event->payload['data']['id']);
    }

    public function test_missing_signature_is_rejected(): void
    {
        $this->deliver(json_encode($this->payload()))->assertForbidden();

        $this->assertSame(0, PaddleWebhookEvent::query()->count());
    }

    public function test_invalid_signatures_are_rejected(): void
    {
        $body = json_encode($this->payload());
        $valid = $this->sign($body);

        $cases = [
            'wrong secret' => $this->sign($body, null, 'some-other-secret'),
            'live secret under sandbox' => $this->sign($body, null, 'live-webhook-secret'),
            'tampered body' => $this->sign($body.' '),
            'garbage header' => 'not-a-signature',
            'unknown key (SDK parser throws)' => 'ts='.time().';h2=abc',
            'no hash' => 'ts='.time(),
            'no timestamp' => 'h1='.hash_hmac('sha256', ':'.$body, self::SECRET),
            'truncated hash' => substr($valid, 0, -10),
        ];

        foreach ($cases as $label => $header) {
            $this->deliver($body, $header)->assertForbidden();
        }

        $this->assertSame(0, PaddleWebhookEvent::query()->count());
    }

    public function test_stale_and_future_timestamps_are_rejected_even_with_a_correct_hmac(): void
    {
        $this->deliverSigned($this->payload(), time() - 60)->assertForbidden();
        $this->deliverSigned($this->payload(), time() + 60)->assertForbidden();

        $this->assertSame(0, PaddleWebhookEvent::query()->count());
    }

    public function test_the_configured_tolerance_is_enforced(): void
    {
        $this->configurePaddle(['webhook_tolerance_seconds' => 120]);

        $this->deliverSigned($this->payload(), time() - 60)->assertOk();
        $this->assertSame(1, PaddleWebhookEvent::query()->count());

        $this->deliverSigned($this->payload(['event_id' => 'evt_other1']), time() - 600)->assertForbidden();
        $this->assertSame(1, PaddleWebhookEvent::query()->count());
    }

    public function test_malformed_signed_payloads_are_rejected_without_storing(): void
    {
        foreach (['{not json', '[]', '"a string"', '123', 'null'] as $body) {
            $this->deliver($body, $this->sign($body))->assertStatus(400);
        }

        $this->assertSame(0, PaddleWebhookEvent::query()->count());
    }

    public function test_missing_or_invalid_event_id_and_type_are_rejected(): void
    {
        $base = $this->payload();

        $withoutId = $base;
        unset($withoutId['event_id']);
        $withoutType = $base;
        unset($withoutType['event_type']);

        $this->deliverSigned($withoutId)->assertStatus(400);
        $this->deliverSigned($withoutType)->assertStatus(400);
        $this->deliverSigned($this->payload(['event_id' => '']))->assertStatus(400);
        $this->deliverSigned($this->payload(['event_id' => ['evt_1']]))->assertStatus(400);
        $this->deliverSigned($this->payload(['event_id' => 'not_an_event_id']))->assertStatus(400);
        $this->deliverSigned($this->payload(['event_id' => 'evt_'.str_repeat('a', 61)]))->assertStatus(400);
        $this->deliverSigned($this->payload(['event_type' => 'Bad Type!']))->assertStatus(400);

        $this->assertSame(0, PaddleWebhookEvent::query()->count());
    }

    public function test_oversized_bodies_are_rejected(): void
    {
        $body = json_encode($this->payload(['data' => ['pad' => str_repeat('x', 1_100_000)]]));

        $this->deliver($body, $this->sign($body))->assertStatus(413);

        $this->assertSame(0, PaddleWebhookEvent::query()->count());
    }

    public function test_duplicate_delivery_is_acknowledged_without_a_second_record(): void
    {
        $this->deliverSigned($this->payload())->assertOk();

        $retry = $this->payload(['data' => ['id' => 'txn_changed']]);
        $this->deliverSigned($retry)->assertOk()->assertJson(['status' => 'ok']);

        $event = PaddleWebhookEvent::query()->sole();
        $this->assertSame('txn_01hv8x8x8x8x8x8x8x8x8x8x8x', $event->payload['data']['id'], 'the first stored event is never overwritten');
    }

    public function test_concurrent_duplicate_delivery_is_resolved_by_the_unique_index(): void
    {
        // Simulates a parallel request committing the same event between our request's checks and its insert.
        $raced = false;

        PaddleWebhookEvent::creating(function (PaddleWebhookEvent $event) use (&$raced): void {
            if ($raced) {
                return;
            }

            $raced = true;

            DB::table('paddle_webhook_events')->insert([
                'provider_event_id' => $event->provider_event_id,
                'event_type' => $event->event_type,
                'status' => 'received',
                'attempts' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $this->deliverSigned($this->payload())->assertOk()->assertJson(['status' => 'ok']);

        $this->assertTrue($raced);
        $this->assertSame(1, PaddleWebhookEvent::query()->count());
    }

    public function test_unknown_event_types_are_stored_and_trigger_nothing(): void
    {
        $this->deliverSigned($this->payload([
            'event_id' => 'evt_unknown1',
            'event_type' => 'brand_new.thing_happened',
        ]))->assertOk();

        $event = PaddleWebhookEvent::query()->sole();
        $this->assertSame('brand_new.thing_happened', $event->event_type);
        $this->assertSame('received', $event->status);
        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
    }

    public function test_payload_is_encrypted_at_rest(): void
    {
        $this->deliverSigned($this->payload())->assertOk();

        $raw = (string) DB::table('paddle_webhook_events')->value('payload');

        $this->assertNotSame('', $raw);
        $this->assertStringNotContainsString('txn_01hv8x8x8x8x8x8x8x8x8x8x8x', $raw);
        $this->assertStringNotContainsString('custom_data', $raw);
        $this->assertSame('txn_01hv8x8x8x8x8x8x8x8x8x8x8x', PaddleWebhookEvent::query()->sole()->payload['data']['id']);
    }

    public function test_webhook_route_has_no_session_csrf_or_user_middleware(): void
    {
        // The framework skips CSRF while running unit tests, so assert the route is outside the web stack instead.
        $route = app('router')->getRoutes()->getByName('webhooks.paddle');
        $middleware = implode(' ', app('router')->gatherRouteMiddleware($route));

        $this->assertNotContains('web', $route->gatherMiddleware());
        $this->assertDoesNotMatchRegularExpression('/csrf|forgery|StartSession|EnsureUserIsActive|Authenticate|EncryptCookies/i', $middleware);
        $this->assertSame(['POST'], $route->methods());
        $this->assertSame('webhooks/paddle', $route->uri());
    }

    public function test_webhook_does_not_depend_on_a_session_or_login(): void
    {
        $this->deliverSigned($this->payload())
            ->assertOk()
            ->assertHeaderMissing('Set-Cookie');

        $this->assertGuest();
    }

    public function test_only_post_is_accepted(): void
    {
        $this->get(route('webhooks.paddle'))->assertStatus(405);
    }

    public function test_live_or_unknown_environment_fails_closed_without_storing(): void
    {
        $body = json_encode($this->payload());

        foreach (['live', 'staging', ''] as $environment) {
            $this->configurePaddle(['environment' => $environment]);

            // Even a perfectly signed delivery (with the live secret) is not accepted.
            $header = $this->sign($body, null, $environment === 'live' ? 'live-webhook-secret' : self::SECRET);
            $this->deliver($body, $header)->assertStatus(503);
        }

        $this->assertSame(0, PaddleWebhookEvent::query()->count());
    }

    public function test_missing_webhook_secret_or_invalid_tolerance_fails_closed(): void
    {
        $body = json_encode($this->payload());

        $this->configurePaddle(['environments.sandbox.webhook_secret' => '']);
        $this->deliver($body, $this->sign($body, null, ''))->assertStatus(503);

        $this->configurePaddle(['environments.sandbox.webhook_secret' => null]);
        $this->deliver($body, $this->sign($body))->assertStatus(503);

        $this->configurePaddle(['webhook_tolerance_seconds' => 0]);
        $this->deliver($body, $this->sign($body))->assertStatus(503);

        $this->assertSame(0, PaddleWebhookEvent::query()->count());
    }

    public function test_persistence_failure_is_not_acknowledged_and_leaks_nothing(): void
    {
        Log::spy();

        PaddleWebhookEvent::creating(function (): void {
            throw new \RuntimeException('SQLSTATE secret internal detail');
        });

        $response = $this->deliverSigned($this->payload());

        $response->assertStatus(500);
        $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
        $this->assertStringNotContainsString(self::SECRET, $response->getContent());
        $this->assertSame(0, PaddleWebhookEvent::query()->count());
    }

    public function test_rejections_are_logged_without_secrets_or_payload(): void
    {
        $logged = [];

        Log::shouldReceive('warning')->andReturnUsing(function (...$arguments) use (&$logged): void {
            $logged[] = json_encode($arguments);
        });

        $body = json_encode($this->payload());
        $header = $this->sign($body, null, 'some-other-secret');
        $this->deliver($body, $header)->assertForbidden();

        $this->assertNotEmpty($logged);

        foreach ($logged as $line) {
            $this->assertStringNotContainsString(self::SECRET, $line);
            $this->assertStringNotContainsString('some-other-secret', $line);
            $this->assertStringNotContainsString('txn_', $line);
            $this->assertStringNotContainsString('h1=', $line);
        }
    }

    public function test_a_valid_payment_event_changes_nothing_else(): void
    {
        $packages = $this->createPaddlePackages();
        $user = User::factory()->create();

        $checkout = SubscriptionCheckout::query()->create([
            'user_id' => $user->getKey(),
            'subscription_package_id' => $packages['starter']->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_transaction_id' => 'txn_01hv8x8x8x8x8x8x8x8x8x8x8x',
            'status' => 'created',
            'expires_at' => now()->addMinutes(30),
        ]);

        $before = $checkout->fresh()->only(['status', 'subscription_id', 'completed_at', 'failure_reason', 'updated_at']);

        $this->deliverSigned($this->payload([
            'data' => [
                'id' => 'txn_01hv8x8x8x8x8x8x8x8x8x8x8x',
                'status' => 'completed',
                'custom_data' => [
                    'user_id' => (string) $user->getKey(),
                    'checkout_id' => (string) $checkout->getKey(),
                ],
            ],
        ]))->assertOk();

        $this->assertSame(1, PaddleWebhookEvent::query()->count());
        $this->assertSame(0, Subscription::query()->count(), 'no subscription is created');
        $this->assertSame(0, SubscriptionPayment::query()->count(), 'no payment record is created');
        $this->assertEquals($before, $checkout->fresh()->only(array_keys($before)), 'checkout is untouched');
        $this->assertSame('created', $checkout->fresh()->status);

        $access = app(SubscriptionAccessService::class)->for($user->fresh());
        $this->assertFalse($access->hasAccess, 'no paid access is granted');

        $this->actingAs($user)->get('/workspace')->assertRedirect(route('account.show'));
    }
}
