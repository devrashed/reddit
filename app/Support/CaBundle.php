<?php

namespace App\Support;

class CaBundle
{
    /**
     * Return TLS verification options for Laravel's HTTP client.
     *
     * Local PHP/cURL builds can point at a missing CA file even when CLI curl
     * works. Prefer an explicit path or the PHP OpenSSL CA bundle.
     *
     * @return array<string, string>
     */
    public static function verifyOptions(): array
    {
        $candidates = [
            config('app.ca_bundle'),
            ini_get('openssl.cafile'),
            ini_get('curl.cainfo'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate)) {
                return ['verify' => $candidate];
            }
        }

        return [];
    }
}
