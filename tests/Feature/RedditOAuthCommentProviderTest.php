<?php

namespace Tests\Feature;

use App\Contracts\RedditCommentProvider;
use App\Exceptions\CommentCollectionException;
use App\Models\RedditPost;
use App\Services\Reddit\RedditOAuthCommentProvider;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RedditOAuthCommentProviderTest extends TestCase
{
    public function test_it_fetches_comments_through_the_oauth_api_and_caches_the_token(): void
    {
        config()->set('comments.reddit_oauth.client_id', 'approved-client');
        config()->set('comments.reddit_oauth.client_secret', 'approved-secret');
        config()->set('comments.reddit_oauth.user_agent', 'QA-Test/1.0');
        config()->set('comments.reddit_oauth.token_url', 'https://www.reddit.com/api/v1/access_token');
        config()->set('comments.reddit_oauth.api_base_url', 'https://oauth.reddit.com');
        config()->set('comments.reddit_oauth.limit', 100);
        config()->set('comments.reddit_oauth.depth', 10);
        config()->set('comments.reddit_oauth.sort', 'top');

        Http::fake([
            'https://www.reddit.com/api/v1/access_token' => Http::response([
                'access_token' => 'oauth-token',
                'expires_in' => 3600,
            ]),
            'https://oauth.reddit.com/comments/post1*' => Http::response([
                ['kind' => 'Listing', 'data' => ['children' => []]],
                ['kind' => 'Listing', 'data' => ['children' => []]],
            ]),
        ]);

        $provider = app(RedditOAuthCommentProvider::class);
        $post = new RedditPost(['reddit_id' => 'post1']);

        $this->assertTrue($provider->isConfigured());
        $this->assertSame('reddit_oauth', $provider->name());
        $this->assertCount(2, $provider->fetch($post));
        $this->assertCount(2, $provider->fetch($post));

        Http::assertSentCount(3);
        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://www.reddit.com/api/v1/access_token'
                && $request->hasHeader('Authorization');
        });
        Http::assertSent(function ($request): bool {
            return str_starts_with($request->url(), 'https://oauth.reddit.com/comments/post1')
                && ! str_contains($request->url(), '.json')
                && $request->hasHeader('Authorization', 'Bearer oauth-token')
                && $request->hasHeader('User-Agent', 'QA-Test/1.0');
        });
    }

    public function test_http_429_is_retryable(): void
    {
        $this->configureProvider();
        Http::fake([
            'https://www.reddit.com/api/v1/access_token' => Http::response([
                'access_token' => 'oauth-token',
                'expires_in' => 3600,
            ]),
            'https://oauth.reddit.com/comments/post1*' => Http::response([], 429),
        ]);

        try {
            app(RedditOAuthCommentProvider::class)->fetch(new RedditPost(['reddit_id' => 'post1']));
            $this->fail('Expected a provider exception.');
        } catch (CommentCollectionException $exception) {
            $this->assertTrue($exception->retryable);
            $this->assertStringContainsString('429', $exception->getMessage());
        }
    }

    public function test_http_server_errors_are_retryable(): void
    {
        $this->configureProvider();
        Http::fake([
            'https://www.reddit.com/api/v1/access_token' => Http::response([
                'access_token' => 'oauth-token',
                'expires_in' => 3600,
            ]),
            'https://oauth.reddit.com/comments/post1*' => Http::response([], 503),
        ]);

        try {
            app(RedditOAuthCommentProvider::class)->fetch(new RedditPost(['reddit_id' => 'post1']));
            $this->fail('Expected a provider exception.');
        } catch (CommentCollectionException $exception) {
            $this->assertTrue($exception->retryable);
            $this->assertStringContainsString('503', $exception->getMessage());
        }
    }

    public function test_authentication_and_not_found_errors_are_not_retryable(): void
    {
        foreach ([401, 404] as $status) {
            $this->configureProvider();
            Http::fake([
                'https://www.reddit.com/api/v1/access_token' => Http::response([
                    'access_token' => 'oauth-token',
                    'expires_in' => 3600,
                ]),
                'https://oauth.reddit.com/comments/post1*' => Http::response([], $status),
            ]);

            try {
                app(RedditOAuthCommentProvider::class)->fetch(new RedditPost(['reddit_id' => 'post1']));
                $this->fail('Expected a provider exception for HTTP '.$status.'.');
            } catch (CommentCollectionException $exception) {
                $this->assertFalse($exception->retryable);
            }
        }
    }

    public function test_provider_can_be_swapped_by_configuration(): void
    {
        config()->set('comments.provider', ConfigurableTestCommentProvider::class);

        $provider = app(RedditCommentProvider::class);

        $this->assertInstanceOf(ConfigurableTestCommentProvider::class, $provider);
        $this->assertSame('configurable-test', $provider->name());
    }

    public function test_it_rejects_fetching_when_credentials_are_missing(): void
    {
        config()->set('comments.reddit_oauth.client_id', null);
        config()->set('comments.reddit_oauth.client_secret', null);

        $provider = app(RedditOAuthCommentProvider::class);
        $post = new RedditPost(['reddit_id' => 'post1']);

        $this->assertFalse($provider->isConfigured());
        $this->expectException(CommentCollectionException::class);

        $provider->fetch($post);
    }

    private function configureProvider(): void
    {
        config()->set('comments.reddit_oauth.client_id', 'approved-client');
        config()->set('comments.reddit_oauth.client_secret', 'approved-secret');
        config()->set('comments.reddit_oauth.user_agent', 'QA-Test/1.0');
        config()->set('comments.reddit_oauth.token_url', 'https://www.reddit.com/api/v1/access_token');
        config()->set('comments.reddit_oauth.api_base_url', 'https://oauth.reddit.com');
        config()->set('comments.reddit_oauth.limit', 100);
        config()->set('comments.reddit_oauth.depth', 10);
        config()->set('comments.reddit_oauth.sort', 'top');
    }
}

class ConfigurableTestCommentProvider implements RedditCommentProvider
{
    public function fetch(RedditPost $post): array
    {
        return [];
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function name(): string
    {
        return 'configurable-test';
    }
}
