<?php

namespace App\Services\Payments\Paddle;

use Paddle\SDK\Client;
use Paddle\SDK\Environment;
use Paddle\SDK\Options;

class PaddleClientFactory
{
    public function __construct(private readonly PaddleConfig $config) {}

    public function make(?string $environment = null): Client
    {
        $environment ??= $this->config->environment();

        $this->config->assertValid($environment);

        $credentials = $this->config->credentials($environment);

        return new Client(
            apiKey: $credentials['api_key'],
            options: new Options(
                environment: $environment === 'live'
                    ? Environment::PRODUCTION
                    : Environment::SANDBOX,
            ),
        );
    }
}
