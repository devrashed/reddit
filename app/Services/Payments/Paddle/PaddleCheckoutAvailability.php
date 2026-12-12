<?php

namespace App\Services\Payments\Paddle;

use App\Models\SubscriptionPackage;
use App\Services\Payments\Paddle\Exceptions\PaddleConfigurationException;

class PaddleCheckoutAvailability
{
    public function __construct(
        private readonly PaddleConfig $config,
        private readonly PaddlePaymentService $payment
    ) {}

    /**
     * @param  iterable<int, SubscriptionPackage>  $packages
     * @return array{enabled: bool, client_token: ?string, environment: ?string}
     */
    public function resolve(iterable $packages): array
    {
        try {
            $this->config->assertSandbox();
            $this->config->assertValid();

            $environment = $this->config->environment();

            foreach ($packages as $package) {
                $this->payment->packagePrice($package->slug, $environment);
            }

            return [
                'enabled' => true,
                'client_token' => $this->config->credentials()['client_token'],
                'environment' => $environment,
            ];
        } catch (PaddleConfigurationException) {
            return [
                'enabled' => false,
                'client_token' => null,
                'environment' => null,
            ];
        }
    }
}
