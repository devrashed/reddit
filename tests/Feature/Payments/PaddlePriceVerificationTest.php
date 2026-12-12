<?php

namespace Tests\Feature\Payments;

use App\Models\SubscriptionPackage;
use App\Models\SubscriptionPackagePrice;
use App\Services\Payments\Paddle\Exceptions\PaddleCheckoutException;
use App\Services\Payments\Paddle\PaddleCatalogVerifier;
use App\Services\Payments\Paddle\PaddleClientFactory;
use App\Services\Payments\Paddle\PaddleConfig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Paddle\SDK\Entities\Price;
use Paddle\SDK\Entities\Product;
use RuntimeException;
use Tests\Concerns\InteractsWithPaddle;
use Tests\TestCase;

class PaddlePriceVerificationTest extends TestCase
{
    use InteractsWithPaddle;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configurePaddle();
    }

    public function test_valid_monthly_mapping_passes_verification(): void
    {
        $package = SubscriptionPackage::factory()->create([
            'slug' => 'starter',
            'price' => 29,
            'billing_type' => 'monthly',
            'duration_days' => 30,
        ]);
        $mapping = $this->createPaddleMapping($package);

        app(PaddleCatalogVerifier::class)->assertMapping(
            $mapping,
            $this->price(),
            $this->product()
        );

        $this->addToAssertionCount(1);
    }

    public function test_valid_lifetime_mapping_passes_verification(): void
    {
        $package = SubscriptionPackage::factory()->lifetime()->create([
            'slug' => 'lifetime',
            'price' => 99,
        ]);
        $mapping = $this->createPaddleMapping($package);
        $price = $this->price([
            'id' => 'pri_sandbox_lifetime',
            'product_id' => 'pro_sandbox_lifetime',
            'billing_cycle' => null,
            'unit_price' => ['amount' => '9900', 'currency_code' => 'USD'],
        ]);
        $product = $this->product(['id' => 'pro_sandbox_lifetime']);

        app(PaddleCatalogVerifier::class)->assertMapping($mapping, $price, $product);

        $this->addToAssertionCount(1);
    }

    public function test_price_belonging_to_the_wrong_product_fails(): void
    {
        $mapping = $this->starterMapping();

        $this->expectException(PaddleCheckoutException::class);

        app(PaddleCatalogVerifier::class)->assertMapping(
            $mapping,
            $this->price(['product_id' => 'pro_other']),
            $this->product()
        );
    }

    public function test_wrong_amount_fails(): void
    {
        $mapping = $this->starterMapping();

        $this->expectException(PaddleCheckoutException::class);

        app(PaddleCatalogVerifier::class)->assertMapping(
            $mapping,
            $this->price(['unit_price' => ['amount' => '1000', 'currency_code' => 'USD']]),
            $this->product()
        );
    }

    public function test_wrong_currency_fails(): void
    {
        $mapping = $this->starterMapping();

        $this->expectException(PaddleCheckoutException::class);

        app(PaddleCatalogVerifier::class)->assertMapping(
            $mapping,
            $this->price(['unit_price' => ['amount' => '2900', 'currency_code' => 'EUR']]),
            $this->product()
        );
    }

    public function test_wrong_billing_interval_fails(): void
    {
        $mapping = $this->starterMapping();

        $this->expectException(PaddleCheckoutException::class);

        app(PaddleCatalogVerifier::class)->assertMapping(
            $mapping,
            $this->price(['billing_cycle' => ['interval' => 'year', 'frequency' => 1]]),
            $this->product()
        );
    }

    public function test_one_time_mapping_with_a_billing_cycle_fails(): void
    {
        $package = SubscriptionPackage::factory()->lifetime()->create(['slug' => 'lifetime', 'price' => 99]);
        $mapping = $this->createPaddleMapping($package);
        $price = $this->price([
            'id' => 'pri_sandbox_lifetime',
            'product_id' => 'pro_sandbox_lifetime',
            'unit_price' => ['amount' => '9900', 'currency_code' => 'USD'],
        ]);

        $this->expectException(PaddleCheckoutException::class);

        app(PaddleCatalogVerifier::class)->assertMapping(
            $mapping,
            $price,
            $this->product(['id' => 'pro_sandbox_lifetime'])
        );
    }

    public function test_inactive_price_fails(): void
    {
        $mapping = $this->starterMapping();

        $this->expectException(PaddleCheckoutException::class);

        app(PaddleCatalogVerifier::class)->assertMapping(
            $mapping,
            $this->price(['status' => 'archived']),
            $this->product()
        );
    }

    public function test_inactive_product_fails(): void
    {
        $mapping = $this->starterMapping();

        $this->expectException(PaddleCheckoutException::class);

        app(PaddleCatalogVerifier::class)->assertMapping(
            $mapping,
            $this->price(),
            $this->product(['status' => 'archived'])
        );
    }

    public function test_inactive_mapping_fails(): void
    {
        $mapping = $this->starterMapping();
        $mapping->forceFill(['is_active' => false])->save();

        $this->expectException(PaddleCheckoutException::class);

        app(PaddleCatalogVerifier::class)->assertMapping(
            $mapping->fresh(),
            $this->price(),
            $this->product()
        );
    }

    public function test_paddle_api_failure_is_wrapped_as_a_safe_checkout_error(): void
    {
        $mapping = $this->starterMapping();
        $factory = Mockery::mock(PaddleClientFactory::class);
        $factory->shouldReceive('make')->once()->andThrow(new RuntimeException('Paddle timeout'));

        $verifier = new PaddleCatalogVerifier($factory, app(PaddleConfig::class));

        $this->expectException(PaddleCheckoutException::class);

        $verifier->verify($mapping);
    }

    public function test_cross_environment_mapping_fails(): void
    {
        $package = SubscriptionPackage::factory()->create(['slug' => 'starter', 'price' => 29]);
        $mapping = $this->createPaddleMapping($package, 'live');

        $this->expectException(PaddleCheckoutException::class);

        app(PaddleCatalogVerifier::class)->assertMapping(
            $mapping,
            $this->price(['id' => 'pri_live_starter', 'product_id' => 'pro_live_starter']),
            $this->product(['id' => 'pro_live_starter'])
        );
    }

    private function starterMapping(): SubscriptionPackagePrice
    {
        $package = SubscriptionPackage::factory()->create([
            'slug' => 'starter',
            'price' => 29,
            'billing_type' => 'monthly',
            'duration_days' => 30,
        ]);

        return $this->createPaddleMapping($package);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function price(array $overrides = []): Price
    {
        return Price::from(array_merge([
            'id' => 'pri_sandbox_starter',
            'product_id' => 'pro_sandbox_starter',
            'name' => 'Starter',
            'description' => 'Monthly access',
            'type' => 'standard',
            'billing_cycle' => ['interval' => 'month', 'frequency' => 1],
            'trial_period' => null,
            'tax_mode' => 'account_setting',
            'unit_price' => ['amount' => '2900', 'currency_code' => 'USD'],
            'unit_price_overrides' => [],
            'quantity' => ['minimum' => 1, 'maximum' => 100],
            'status' => 'active',
            'custom_data' => null,
            'created_at' => '2026-01-01T00:00:00Z',
            'updated_at' => '2026-01-01T00:00:00Z',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function product(array $overrides = []): Product
    {
        return Product::from(array_merge([
            'id' => 'pro_sandbox_starter',
            'name' => 'Starter',
            'description' => null,
            'type' => 'standard',
            'tax_category' => 'saas',
            'image_url' => null,
            'custom_data' => null,
            'status' => 'active',
            'prices' => [],
            'created_at' => '2026-01-01T00:00:00Z',
            'updated_at' => '2026-01-01T00:00:00Z',
        ], $overrides));
    }
}
