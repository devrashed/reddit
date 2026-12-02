<?php

namespace Tests\Feature;

use App\Enums\CommentCollectionStatus;
use App\Jobs\CollectRedditPostComments;
use App\Models\RedditComment;
use App\Models\RedditPost;
use App\Models\Subreddit;
use App\Services\Reddit\LocalFixtureCommentProvider;
use App\Services\Reddit\RedditCommentParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocalFixtureCommentProviderTest extends TestCase
{
    use RefreshDatabase;

    public function test_fixture_provider_returns_parseable_nested_comments_without_http(): void
    {
        Http::fake();

        $provider = new LocalFixtureCommentProvider;
        $post = new RedditPost([
            'reddit_id' => 'fixture1',
            'permalink' => '/r/SaaS/comments/fixture1/post/',
        ]);

        $this->assertTrue($provider->isConfigured());

        $parsed = app(RedditCommentParser::class)->parse($provider->fetch($post));

        $this->assertCount(2, $parsed['comments']);
        $this->assertLessThanOrEqual(32, strlen($parsed['comments'][0]['reddit_comment_id']));
        $this->assertLessThanOrEqual(32, strlen($parsed['comments'][1]['reddit_comment_id']));
        $this->assertSame(0, $parsed['comments'][0]['depth']);
        $this->assertSame(1, $parsed['comments'][1]['depth']);
        $this->assertSame('t1_'.$parsed['comments'][0]['reddit_comment_id'], $parsed['comments'][1]['parent_id']);
        Http::assertNothingSent();
    }

    public function test_diagnostic_command_fetches_without_saving_or_changing_status(): void
    {
        Http::fake();
        config()->set('comments.provider', LocalFixtureCommentProvider::class);

        $post = $this->createPost('diagnostic1');

        $this->artisan('reddit:test-comment-provider', [
            'post' => $post->getKey(),
            '--fetch' => true,
        ])
            ->expectsOutputToContain('Provider: local_fixture')
            ->expectsOutputToContain('Fetched and parsed 2 comment(s)')
            ->assertSuccessful();

        $this->assertDatabaseCount('reddit_comments', 0);
        $this->assertSame(CommentCollectionStatus::Pending, $post->fresh()->comments_collection_status);
        $this->assertSame(0, $post->fresh()->comment_collection_attempts);
        Http::assertNothingSent();
    }

    public function test_local_fixture_provider_runs_through_the_database_queue_worker(): void
    {
        Http::fake();
        Cache::flush();
        config()->set('comments.provider', LocalFixtureCommentProvider::class);
        config()->set('queue.default', 'database');

        $post = $this->createPost('local-worker1');

        CollectRedditPostComments::dispatch($post->getKey());

        $this->assertDatabaseCount('jobs', 1);

        $this->artisan('queue:work', ['--once' => true])
            ->assertSuccessful();

        $post->refresh();

        $this->assertSame(CommentCollectionStatus::Completed, $post->comments_collection_status);
        $this->assertSame(1, $post->comment_collection_attempts);
        $this->assertSame(2, RedditComment::query()->where('post_id', $post->getKey())->count());
        $comments = RedditComment::query()
            ->where('post_id', $post->getKey())
            ->get()
            ->keyBy('depth');

        $this->assertStringStartsWith('fx', $comments[0]->reddit_comment_id);
        $this->assertStringStartsWith('fx', $comments[1]->reddit_comment_id);
        $this->assertSame('t1_'.$comments[0]->reddit_comment_id, $comments[1]->parent_id);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertDatabaseCount('ai_analyses', 0);
        Http::assertNothingSent();
    }

    private function createPost(string $redditId): RedditPost
    {
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        return RedditPost::query()->create([
            'subreddit_id' => $subreddit->getKey(),
            'reddit_id' => $redditId,
            'title' => 'Post '.$redditId,
            'selftext' => 'Body '.$redditId,
            'score' => 5,
            'num_comments' => 2,
            'permalink' => '/r/SaaS/comments/'.$redditId.'/post/',
            'post_url' => 'https://www.reddit.com/r/SaaS/comments/'.$redditId.'/post/',
            'comment_url' => 'https://www.reddit.com/r/SaaS/comments/'.$redditId.'/post/.json',
            'reddit_created_at' => now()->subDay(),
            'first_fetched_at' => now()->subDay(),
            'last_fetched_at' => now()->subDay(),
            'comments_collection_status' => CommentCollectionStatus::Pending,
            'comment_collection_attempts' => 0,
        ]);
    }
}
