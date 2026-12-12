<?php

namespace Tests\Feature\Payments;

use App\Models\BillingCustomer;
use App\Models\SubscriptionCheckout;
use App\Models\User;
use App\Services\Payments\Paddle\PaddlePaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithPaddle;
use Tests\TestCase;

class PaddlePaymentServiceTest extends TestCase
{
    use InteractsWithPaddle;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configurePaddle();
    }

    public function test_existing_billing_customer_is_reused_without_an_api_call(): void
    {
        $user = User::factory()->create();
        $customer = BillingCustomer::query()->create([
            'user_id' => $user->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_customer_id' => 'ctm_sandbox_existing',
        ]);

        $result = app(PaddlePaymentService::class)->findOrCreateCustomer($user);

        $this->assertTrue($result->is($customer));
        $this->assertSame('ctm_sandbox_existing', $result->provider_customer_id);
    }

    public function test_transaction_operation_uses_the_verified_server_mapping_and_local_reference(): void
    {
        $packages = $this->createPaddlePackages();
        $mapping = $this->createPaddleMapping($packages['starter']);
        $user = User::factory()->create();
        $customer = BillingCustomer::query()->create([
            'user_id' => $user->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_customer_id' => 'ctm_sandbox_operation',
        ]);
        $checkout = SubscriptionCheckout::query()->create([
            'user_id' => $user->getKey(),
            'subscription_package_id' => $packages['starter']->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_transaction_id' => 'local_operation',
            'idempotency_key' => 'operation-key',
            'status' => 'pending',
            'expires_at' => now()->addMinutes(30),
        ]);

        $operation = app(PaddlePaymentService::class)->buildTransactionOperation(
            $checkout,
            $mapping,
            $customer,
            $user
        );

        $this->assertCount(1, $operation->items);
        $this->assertSame('pri_sandbox_starter', $operation->items[0]->priceId);
        $this->assertSame(1, $operation->items[0]->quantity);
        $this->assertSame('ctm_sandbox_operation', $operation->customerId);
        $this->assertSame('USD', $operation->currencyCode->getValue());
        $this->assertSame([
            'user_id' => (string) $user->getKey(),
            'checkout_id' => (string) $checkout->getKey(),
            'checkout_reference' => 'operation-key',
            'package_id' => (string) $packages['starter']->getKey(),
            'environment' => 'sandbox',
        ], $operation->customData->data);
    }
}
