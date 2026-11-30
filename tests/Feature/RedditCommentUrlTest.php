<?php

namespace Tests\Feature;

use App\Models\RedditPost;
use App\Models\Subreddit;
use App\Services\Reddit\RedditCommentUrlBackfillService;
use App\Services\Reddit\RedditCommentUrlGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedditCommentUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_generator_normalizes_reddit_post_urls(): void
    {
        $generator = app(RedditCommentUrlGenerator::class);
        $expected = 'https://www.reddit.com/r/SaaS/comments/1u0z4vz/new_rule_banning_a_saas_product_category_no/.json';

        $this->assertSame($expected, $generator->generate(
            'https://www.reddit.com/r/SaaS/comments/1u0z4vz/new_rule_banning_a_saas_product_category_no/'
        ));
        $this->assertSame($expected, $generator->generate(
            'https://www.reddit.com/r/SaaS/comments/1u0z4vz/new_rule_banning_a_saas_product_category_no/.json'
        ));
        $this->assertSame($expected, $generator->generate(
            'https://www.reddit.com/r/SaaS/comments/1u0z4vz/new_rule_banning_a_saas_product_category_no/.json/?utm_source=test#fragment'
        ));
        $this->assertSame($expected, $generator->generate(
            'https://old.reddit.com/r/SaaS/comments/1u0z4vz/new_rule_banning_a_saas_product_category_no/?utm_source=test'
        ));
        $this->assertSame($expected, $generator->generate(
            '/r/SaaS/comments/1u0z4vz/new_rule_banning_a_saas_product_category_no/'
        ));
        $this->assertSame($expected, $generator->generate(
            'https://example.com/external-link',
            '/r/SaaS/comments/1u0z4vz/new_rule_banning_a_saas_product_category_no/'
        ));
    }

    public function test_the_generator_rejects_non_reddit_or_malformed_urls(): void
    {
        $generator = app(RedditCommentUrlGenerator::class);

        $this->assertNull($generator->generate('https://example.com/external-link'));
        $this->assertNull($generator->generate('https://www.reddit.com/r/SaaS/'));
        $this->assertNull($generator->generate('not a URL'));
        $this->assertNull($generator->generate(null, null));
    }

    public function test_backfill_updates_only_missing_comment_urls(): void
    {
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $expected = 'https://www.reddit.com/r/SaaS/comments/backfill1/post/.json';

        $this->createPost($subreddit, 'backfill1', 'https://example.com/external', '/r/SaaS/comments/backfill1/post/');
        $this->createPost($subreddit, 'backfill2', 'https://www.reddit.com/r/SaaS/comments/backfill2/post/', null);
        $this->createPost($subreddit, 'backfill3', 'https://example.com/external', null);
        $this->createPost(
            $subreddit,
            'backfill4',
            'https://www.reddit.com/r/SaaS/comments/backfill4/post/',
            '/r/SaaS/comments/backfill4/post/',
            'https://manual.example/keep-this'
        );

        $result = app(RedditCommentUrlBackfillService::class)->run();

        $this->assertSame(3, $result['scanned']);
        $this->assertSame(2, $result['updated']);
        $this->assertSame($expected, RedditPost::query()->where('reddit_id', 'backfill1')->sole()->comment_url);
        $this->assertSame(
            'https://www.reddit.com/r/SaaS/comments/backfill2/post/.json',
            RedditPost::query()->where('reddit_id', 'backfill2')->sole()->comment_url
        );
        $this->assertNull(RedditPost::query()->where('reddit_id', 'backfill3')->sole()->comment_url);
        $this->assertSame(
            'https://manual.example/keep-this',
            RedditPost::query()->where('reddit_id', 'backfill4')->sole()->comment_url
        );
    }

    public function test_the_backfill_command_reports_updated_rows(): void
    {
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $this->createPost($subreddit, 'command1', null, '/r/SaaS/comments/command1/post/');

        $this->artisan('reddit:backfill-comment-urls')
            ->expectsOutputToContain('Scanned 1 post(s); updated 1 comment URL(s).')
            ->assertSuccessful();

        $this->assertSame(
            'https://www.reddit.com/r/SaaS/comments/command1/post/.json',
            RedditPost::query()->where('reddit_id', 'command1')->sole()->comment_url
        );
    }

    private function createPost(
        Subreddit $subreddit,
        string $redditId,
        ?string $postUrl,
        ?string $permalink,
        ?string $commentUrl = null
    ): RedditPost {
        return RedditPost::query()->create([
            'subreddit_id' => $subreddit->getKey(),
            'reddit_id' => $redditId,
            'title' => 'Post '.$redditId,
            'selftext' => 'Body '.$redditId,
            'author' => 'author_'.$redditId,
            'score' => 5,
            'num_comments' => 5,
            'post_url' => $postUrl,
            'permalink' => $permalink,
            'comment_url' => $commentUrl,
            'reddit_created_at' => now()->subDay(),
            'first_fetched_at' => now()->subDay(),
            'last_fetched_at' => now(),
        ]);
    }
}
