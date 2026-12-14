<?php

namespace Tests\Feature\Payments;

use App\Models\PaddleWebhookEvent;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsPaddleWebhookFixtures;
use Tests\Concerns\InteractsWithPaddle;
use Tests\TestCase;

class PaddleWebhookEndToEndTest extends TestCase
{
    use BuildsPaddleWebhookFixtures;
    use InteractsWithPaddle;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPaddleFixtures();
    }

    /**
     * Sends a real signed webhook (Paddle format: ts=<unix>;h1=<hmac_sha256("<ts>:<body>")>) through the endpoint.
     *
     * @param  array<string, mixed>  $data
     */
    private function deliver(string $type, array $data)
    {
        $body = json_encode([
            'event_id' => 'evt_e2e'.bin2hex(random_bytes(8)),
            'event_type' => $type,
            'occurred_at' => now()->utc()->toIso8601String(),
            'notification_id' => 'ntf_e2e',
            'data' => $data,
        ], JSON_THROW_ON_ERROR);

        $ts = time();

        return $this->call('POST', route('webhooks.paddle'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PADDLE_SIGNATURE' => 'ts='.$ts.';h1='.hash_hmac('sha256', $ts.':'.$body, 'sandbox-webhook-secret'),
        ], $body);
    }

    public function test_a_signed_payment_webhook_activates_a_verified_payer_after_the_response(): void
    {
        $this->configurePaddle(['process_webhooks_after_response' => true]);

        $user = $this->newPayer();
        $checkout = $this->newCheckout($user);

        $this->deliver('transaction.completed', $this->transactionData($checkout))->assertOk();

        $this->assertSame('processed', PaddleWebhookEvent::query()->sole()->status);
        $this->assertSame('completed', $checkout->fresh()->status);
        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame(1, SubscriptionPayment::query()->count());
    }

    public function test_the_full_unverified_flow_over_http_then_verification(): void
    {
        $this->configurePaddle(['process_webhooks_after_response' => true]);

        $user = $this->newPayer(verified: false);
        $checkout = $this->newCheckout($user);

        $this->deliver('transaction.completed', $this->transactionData($checkout))->assertOk();
        // Paddle also delivers the subscription events; they wait because nothing is active yet.
        $this->assertSame('paid', $checkout->fresh()->status);
        $this->assertSame(0, Subscription::query()->count());

        // A redelivery of the payment changes nothing.
        $this->deliver('transaction.completed', $this->transactionData($checkout))->assertOk();
        $this->assertSame(0, Subscription::query()->count());

        $user->markEmailAsVerified();
        event(new Verified($user));

        $this->assertSame('completed', $checkout->fresh()->status);
        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame(1, SubscriptionPayment::query()->count());
    }

    public function test_an_unsigned_or_forged_payment_webhook_changes_nothing(): void
    {
        $this->configurePaddle(['process_webhooks_after_response' => true]);

        $user = $this->newPayer();
        $checkout = $this->newCheckout($user);
        $body = json_encode(['event_id' => 'evt_forged1', 'event_type' => 'transaction.completed', 'occurred_at' => now()->utc()->toIso8601String(), 'data' => $this->transactionData($checkout)]);

        $this->call('POST', route('webhooks.paddle'), [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)->assertForbidden();
        $this->call('POST', route('webhooks.paddle'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_PADDLE_SIGNATURE' => 'ts='.time().';h1='.hash_hmac('sha256', time().':'.$body, 'not-the-secret'),
        ], $body)->assertForbidden();

        $this->assertSame(0, PaddleWebhookEvent::query()->count());
        $this->assertSame('created', $checkout->fresh()->status);
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_the_browser_result_page_never_confirms_a_payment(): void
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user);

        $this->actingAs($user)->get(route('checkout.result', ['status' => 'completed']))->assertOk();

        $this->assertSame('created', $checkout->fresh()->status);
        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_with_after_response_processing_disabled_the_event_waits_for_the_scheduler(): void
    {
        $this->configurePaddle(['process_webhooks_after_response' => false]);

        $checkout = $this->newCheckout($this->newPayer());
        $this->deliver('transaction.completed', $this->transactionData($checkout))->assertOk();

        $this->assertSame('received', PaddleWebhookEvent::query()->sole()->status);
        $this->assertSame('created', $checkout->fresh()->status);

        $this->artisan('paddle:process-webhooks')->assertSuccessful();

        $this->assertSame('completed', $checkout->fresh()->status);
    }
}
