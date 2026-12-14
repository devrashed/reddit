<?php

/*
 * Trusted reverse proxies (read by Laravel's global TrustProxies middleware).
 *
 * Default: null = trust no proxy, X-Forwarded-* headers from clients are ignored (current behaviour).
 * For an HTTPS tunnel on the same machine (ngrok, cloudflared, ...) set:
 *     TRUSTED_PROXIES=127.0.0.1,::1
 * Only requests whose TCP peer is in this list may set the forwarded scheme/host/port. Comma separated
 * IPs/CIDRs. A "*" wildcard trusts whoever connects, so it is refused when APP_ENV=production.
 */
$proxies = trim((string) env('TRUSTED_PROXIES', ''));

if ($proxies === '' || (in_array($proxies, ['*', '**'], true) && env('APP_ENV') === 'production')) {
    $proxies = null;
}

return [
    'proxies' => $proxies,
];
