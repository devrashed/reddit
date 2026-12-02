<?php

namespace App\Services\Reddit;

use App\Contracts\RedditCommentProvider;
use App\Exceptions\CommentCollectionException;
use App\Models\RedditPost;
use App\Support\CaBundle;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class RedditOAuthCommentProvider implements RedditCommentProvider
{
    public function name(): string
    {
        return 'reddit_oauth';
    }

    public function isConfigured(): bool
    {
        $config = $this->config();

        return filled($config['client_id'] ?? null)
            && filled($config['client_secret'] ?? null);
    }

    /**
     * Fetch the Reddit comments listing through the approved OAuth API.
     *
     * @return array<mixed>
     */
    public function fetch(RedditPost $post): array
    {
        if (! $this->isConfigured()) {
            throw new CommentCollectionException(
                'Reddit comments provider is not configured. Set the approved Reddit API credentials.'
            );
        }

        $config = $this->config();

        try {
            $response = $this->request()->withToken($this->accessToken())
                ->withHeaders([
                    'User-Agent' => (string) ($config['user_agent'] ?? 'RedditBusinessLab/1.0'),
                    'Accept' => 'application/json',
                ])
                ->get(
                    rtrim((string) ($config['api_base_url'] ?? 'https://oauth.reddit.com'), '/')
                        .'/comments/'.rawurlencode($post->reddit_id),
                    [
                        'raw_json' => 1,
                        'limit' => max(1, (int) ($config['limit'] ?? 100)),
                        'depth' => max(0, (int) ($config['depth'] ?? 10)),
                        'sort' => (string) ($config['sort'] ?? 'top'),
                    ]
                );
        } catch (ConnectionException $exception) {
            throw new CommentCollectionException(
                'The Reddit comments provider could not be reached.',
                true,
                $exception
            );
        }

        if ($response->failed()) {
            $status = $response->status();

            throw new CommentCollectionException(
                'The Reddit comments provider returned HTTP '.$status.'.',
                $status === 429 || $status >= 500
            );
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new CommentCollectionException(
                'The Reddit comments provider returned an invalid JSON response.'
            );
        }

        return $payload;
    }

    private function accessToken(): string
    {
        $config = $this->config();
        $clientId = (string) ($config['client_id'] ?? '');
        $cacheKey = 'reddit-oauth-token:'.sha1($clientId);
        $cached = Cache::get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        try {
            $response = $this->request()->asForm()
                ->withBasicAuth($clientId, (string) ($config['client_secret'] ?? ''))
                ->withHeaders([
                    'User-Agent' => (string) ($config['user_agent'] ?? 'RedditBusinessLab/1.0'),
                    'Accept' => 'application/json',
                ])
                ->post((string) ($config['token_url'] ?? 'https://www.reddit.com/api/v1/access_token'), [
                    'grant_type' => 'client_credentials',
                ]);
        } catch (ConnectionException $exception) {
            throw new CommentCollectionException(
                'The Reddit OAuth token endpoint could not be reached.',
                true,
                $exception
            );
        }

        if ($response->failed()) {
            $status = $response->status();

            throw new CommentCollectionException(
                'The Reddit OAuth token request failed with HTTP '.$status.'.',
                $status === 429 || $status >= 500
            );
        }

        $payload = $response->json();
        $token = is_array($payload) ? ($payload['access_token'] ?? null) : null;

        if (! is_string($token) || $token === '') {
            throw new CommentCollectionException(
                'The Reddit OAuth provider did not return an access token.'
            );
        }

        $expiresIn = max(60, (int) ($payload['expires_in'] ?? 3600) - 60);
        Cache::put($cacheKey, $token, now()->addSeconds($expiresIn));

        return $token;
    }

    private function request(): PendingRequest
    {
        return Http::timeout(max(1, (int) config('comments.http_timeout', 20)))
            ->connectTimeout(max(1, (int) config('comments.http_connect_timeout', 10)))
            ->withOptions(CaBundle::verifyOptions());
    }

    /**
     * @return array<string, mixed>
     */
    private function config(): array
    {
        return (array) config('comments.reddit_oauth', []);
    }
}
