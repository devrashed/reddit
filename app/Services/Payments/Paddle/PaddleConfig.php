<?php

namespace App\Services\Payments\Paddle;

use App\Services\Payments\Paddle\Exceptions\PaddleConfigurationException;
use Illuminate\Contracts\Config\Repository;

class PaddleConfig
{
    private const ENVIRONMENTS = ['sandbox', 'live'];

    public function __construct(private readonly Repository $config) {}

    public function environment(): string
    {
        return (string) $this->config->get('paddle.environment', 'sandbox');
    }

    public function assertSandbox(): void
    {
        if ($this->environment() !== 'sandbox') {
            throw new PaddleConfigurationException('Paddle checkout is restricted to the sandbox environment.');
        }
    }

    public function assertValid(?string $environment = null): void
    {
        $environment ??= $this->environment();

        if (! in_array($environment, self::ENVIRONMENTS, true)) {
            throw new PaddleConfigurationException(
                "Unsupported Paddle environment [{$environment}]. Expected sandbox or live."
            );
        }

        $settings = $this->settings($environment);

        foreach (['api_key', 'client_token', 'webhook_secret'] as $credential) {
            if (! is_string($settings[$credential] ?? null) || trim($settings[$credential]) === '') {
                throw new PaddleConfigurationException(
                    "Paddle {$environment} credential [{$credential}] is not configured."
                );
            }
        }

        $products = (array) ($settings['products'] ?? []);
        $prices = (array) ($settings['prices'] ?? []);

        foreach (['starter', 'lifetime'] as $requiredPackage) {
            if (! array_key_exists($requiredPackage, $products) || ! array_key_exists($requiredPackage, $prices)) {
                throw new PaddleConfigurationException(
                    "Paddle {$environment} product and price mappings are incomplete."
                );
            }
        }

        foreach (array_keys($prices) as $packageSlug) {
            $productId = $products[$packageSlug] ?? null;
            $priceId = $prices[$packageSlug] ?? null;

            if (! is_string($productId) || ! str_starts_with($productId, 'pro_')) {
                throw new PaddleConfigurationException(
                    "Paddle {$environment} product mapping for [{$packageSlug}] is invalid."
                );
            }

            if (! is_string($priceId) || ! str_starts_with($priceId, 'pri_')) {
                throw new PaddleConfigurationException(
                    "Paddle {$environment} price mapping for [{$packageSlug}] is invalid."
                );
            }
        }
    }

    /**
     * @return array{api_key: string, client_token: string, webhook_secret: string, products: array<string, string>, prices: array<string, string>}
     */
    public function credentials(?string $environment = null): array
    {
        $environment ??= $this->environment();

        if (! in_array($environment, self::ENVIRONMENTS, true)) {
            throw new PaddleConfigurationException(
                "Unsupported Paddle environment [{$environment}]."
            );
        }

        $settings = $this->settings($environment);

        return [
            'api_key' => (string) ($settings['api_key'] ?? ''),
            'client_token' => (string) ($settings['client_token'] ?? ''),
            'webhook_secret' => (string) ($settings['webhook_secret'] ?? ''),
            'products' => (array) ($settings['products'] ?? []),
            'prices' => (array) ($settings['prices'] ?? []),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function settings(string $environment): array
    {
        $settings = $this->config->get("paddle.environments.{$environment}");

        if (! is_array($settings)) {
            throw new PaddleConfigurationException(
                "Paddle environment [{$environment}] is not configured."
            );
        }

        return $settings;
    }
}
