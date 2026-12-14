<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\InteractsWithPaddle;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    use InteractsWithPaddle;
    use RefreshDatabase;

    private const TUNNEL = 'tunnel.example.test';

    protected function setUp(): void
    {
        parent::setUp();

        // Independent of the developer's local .env (which may legitimately set TRUSTED_PROXIES).
        config(['trustedproxy.proxies' => null]);

        Route::get('/_probe', fn (Request $request) => response()->json([
            'secure' => $request->isSecure(),
            'host' => $request->getHost(),
            'url' => url('/x'),
            'asset' => asset('js/paddle-checkout.js'),
        ]));
    }

    protected function tearDown(): void
    {
        // The trusted-proxy list is static request state; do not leak it into other tests.
        Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_FOR);

        parent::tearDown();
    }

    /** Path+query of an absolute URL, requested against the local http origin the app really listens on. */
    private function localOrigin(string $url): string
    {
        return 'http://localhost:8000'.parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY);
    }

    /** @return array<string, string> */
    private function tunnelHeaders(): array
    {
        return ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => self::TUNNEL, 'X-Forwarded-Port' => '443'];
    }

    public function test_local_http_development_is_unchanged_by_default(): void
    {
        $this->assertNull($this->resolveConfig(['APP_ENV' => 'local']), 'no proxy is trusted unless TRUSTED_PROXIES is set');

        $this->getJson('http://localhost:8000/_probe')
            ->assertOk()
            ->assertJson(['secure' => false, 'host' => 'localhost', 'url' => 'http://localhost:8000/x'])
            ->assertJsonPath('asset', 'http://localhost:8000/js/paddle-checkout.js');
    }

    public function test_forwarded_headers_are_ignored_when_no_proxy_is_trusted(): void
    {
        $this->withHeaders($this->tunnelHeaders())
            ->getJson('http://localhost:8000/_probe')
            ->assertOk()
            ->assertJson(['secure' => false, 'host' => 'localhost']);
    }

    public function test_https_urls_are_generated_behind_the_configured_trusted_proxy(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1,::1']);

        $this->withHeaders($this->tunnelHeaders())
            ->getJson('http://localhost:8000/_probe')
            ->assertOk()
            ->assertJson(['secure' => true, 'host' => self::TUNNEL, 'url' => 'https://'.self::TUNNEL.'/x'])
            ->assertJsonPath('asset', 'https://'.self::TUNNEL.'/js/paddle-checkout.js');
    }

    public function test_forwarded_headers_from_an_untrusted_peer_are_ignored(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
            ->withHeaders($this->tunnelHeaders())
            ->getJson('http://localhost:8000/_probe')
            ->assertOk()
            ->assertJson(['secure' => false, 'host' => 'localhost']);
    }

    public function test_redirects_keep_the_https_tunnel_host(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1']);

        $this->withHeaders($this->tunnelHeaders())
            ->get('http://localhost:8000/dashboard')
            ->assertRedirectContains('https://'.self::TUNNEL.'/');
    }

    public function test_signed_verification_link_is_bound_to_the_https_tunnel_host(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1']);
        $user = User::factory()->unverified()->create();
        $params = ['id' => $user->getKey(), 'hash' => sha1($user->email)];

        // Generate the link exactly as the notification does: inside a request seen through the tunnel.
        Route::get('/_signed', fn () => response()->json([
            'url' => URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), $params),
        ]));

        $url = $this->withHeaders($this->tunnelHeaders())->getJson('http://localhost:8000/_signed')->json('url');
        $this->assertStringStartsWith('https://'.self::TUNNEL.'/verify-email/', $url);

        // Plain local http (no tunnel headers) must not accept a link signed for the HTTPS host.
        $this->flushHeaders();
        $this->get($this->localOrigin($url))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());

        // The same link through the trusted tunnel verifies the address (and only that).
        $this->withHeaders($this->tunnelHeaders())->get($this->localOrigin($url))->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertDatabaseCount('subscriptions', 0);
    }

    public function test_untrusted_forwarded_headers_cannot_make_a_tunnel_signed_link_valid(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1']);
        $user = User::factory()->unverified()->create();
        Route::get('/_signed', fn () => response()->json([
            'url' => URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
                'id' => $user->getKey(),
                'hash' => sha1($user->email),
            ]),
        ]));
        $url = $this->withHeaders($this->tunnelHeaders())->getJson('http://localhost:8000/_signed')->json('url');

        config(['trustedproxy.proxies' => null]);

        $this->withHeaders($this->tunnelHeaders())->get($this->localOrigin($url))->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_webhook_signature_verification_is_unaffected_by_proxy_trust(): void
    {
        $this->configurePaddle();
        config(['trustedproxy.proxies' => '127.0.0.1']);

        $this->withHeaders($this->tunnelHeaders() + ['Paddle-Signature' => 'ts=1;h1=bad'])
            ->postJson('http://localhost:8000/webhooks/paddle', ['event_id' => 'evt_x'])
            ->assertForbidden();
        $this->assertDatabaseCount('paddle_webhook_events', 0);
    }

    public function test_wildcard_trust_is_refused_in_production_but_allowed_locally(): void
    {
        $this->assertSame('*', $this->resolveConfig(['APP_ENV' => 'local', 'TRUSTED_PROXIES' => '*']));
        $this->assertNull($this->resolveConfig(['APP_ENV' => 'production', 'TRUSTED_PROXIES' => '*']));
        $this->assertNull($this->resolveConfig(['APP_ENV' => 'production', 'TRUSTED_PROXIES' => '']));
        $this->assertSame('127.0.0.1,::1', $this->resolveConfig(['APP_ENV' => 'production', 'TRUSTED_PROXIES' => '127.0.0.1,::1']));
    }

    /** Evaluates config/trustedproxy.php in a clean process so the env() reads are real. */
    private function resolveConfig(array $env): ?string
    {
        $code = 'require '.var_export(base_path('vendor/autoload.php'), true).';'
            .'echo json_encode((require '.var_export(config_path('trustedproxy.php'), true).')["proxies"]);';

        $process = proc_open([PHP_BINARY, '-r', $code], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env + ['PATH' => (string) getenv('PATH'), 'SystemRoot' => (string) getenv('SystemRoot')]);
        $output = stream_get_contents($pipes[1]);
        proc_close($process);

        return json_decode($output, true);
    }
}
