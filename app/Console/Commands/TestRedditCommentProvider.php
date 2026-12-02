<?php

namespace App\Console\Commands;

use App\Contracts\RedditCommentProvider;
use App\Models\RedditPost;
use App\Services\Reddit\RedditCommentParser;
use Illuminate\Console\Command;
use Throwable;

class TestRedditCommentProvider extends Command
{
    protected $signature = 'reddit:test-comment-provider
                            {post? : Reddit post ID to test}
                            {--fetch : Fetch and parse comments without saving them}';

    protected $description = 'Verify the configured Reddit comment provider without storing comments';

    public function handle(
        RedditCommentProvider $provider,
        RedditCommentParser $parser
    ): int {
        $this->info('Provider: '.$provider->name());
        $this->line('Provider class: '.$provider::class);
        $this->line('Configured: '.($provider->isConfigured() ? 'yes' : 'no'));

        if (! $provider->isConfigured()) {
            $this->error('The configured comment provider is not configured or is unavailable in this environment.');

            return self::FAILURE;
        }

        $postId = $this->argument('post');

        if ($postId === null) {
            $this->line('Pass a post ID with --fetch to verify the provider access method.');

            return self::SUCCESS;
        }

        $post = RedditPost::query()->find((int) $postId);

        if ($post === null) {
            $this->error('Reddit post not found.');

            return self::FAILURE;
        }

        $this->line('Post: t3_'.$post->reddit_id.' — '.$post->title);
        $this->line('comment_url: '.($post->comment_url ?: 'missing'));

        if (! $this->option('fetch')) {
            $this->line('Add --fetch to call the provider and parse the response without saving.');

            return self::SUCCESS;
        }

        try {
            $payload = $provider->fetch($post);
            $parsed = $parser->parse($payload);

            $this->info(sprintf(
                'Fetched and parsed %d comment(s), %d more-comment placeholder(s), %d ignored item(s), %d duplicate(s).',
                count($parsed['comments']),
                count($parsed['more']),
                $parsed['ignored'],
                $parsed['duplicates']
            ));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Provider test failed: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
