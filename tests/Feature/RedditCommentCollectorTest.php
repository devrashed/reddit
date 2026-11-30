<?php

namespace Tests\Feature;

use App\Console\Commands\CollectRedditComments;
use App\Contracts\RedditCommentProvider;
use App\Enums\CommentCollectionStatus;
use App\Enums\PostQualificationStatus;
use App\Exceptions\CommentCollectionException;
use App\Jobs\CollectRedditPostComments;
use App\Models\CollectionLog;
use App\Models\RedditComment;
use App\Models\RedditPost;
use App\Models\Subreddit;
use App\Services\Reddit\CommentCollectionSettings;
use App\Services\Reddit\RedditCommentCollector;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use Throwable;

class RedditCommentCollectorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('comments.scope', 'all');
        config()->set('comments.batch_size', 10);
        config()->set('comments.max_attempts', 3);
        config()->set('comments.lock_seconds', 60);

        $this->saveCommentSettings();
    }

    public function test_the_supported_comment_collection_statuses_are_defined(): void
    {
        $this->assertSame(
            ['pending', 'processing', 'completed', 'partial', 'failed'],
            array_map(
                static fn (CommentCollectionStatus $status): string => $status->value,
                CommentCollectionStatus::cases()
            )
        );
    }

    public function test_it_collects_nested_comments_stores_them_and_completes_the_post(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'p1');
        $provider = $this->fakeProvider();
        $this->app->instance(RedditCommentProvider::class, $provider);

        $summary = app(RedditCommentCollector::class)->collect($post);

        $this->assertSame(2, $summary['fetched']);
        $this->assertSame(2, $summary['created']);
        $this->assertSame(1, $summary['more']);

        $post->refresh();
        $this->assertSame(CommentCollectionStatus::Partial, $post->comments_collection_status);
        $this->assertSame(1, $post->comment_collection_attempts);
        $this->assertNotNull($post->comments_collection_started_at);
        $this->assertNotNull($post->comments_collected_at);
        $this->assertStringContainsString('more-comment placeholder', (string) $post->comments_collection_error);

        $comments = RedditComment::query()
            ->where('post_id', $post->getKey())
            ->get()
            ->keyBy('reddit_comment_id');

        $this->assertCount(2, $comments);
        $this->assertSame('Top-level comment', $comments['c1']->body);
        $this->assertSame('t3_p1', $comments['c1']->parent_id);
        $this->assertSame(0, $comments['c1']->depth);
        $this->assertSame('/r/SaaS/comments/p1/top/c1/', $comments['c1']->permalink);
        $this->assertSame('t1_c1', $comments['c2']->parent_id);
        $this->assertSame(1, $comments['c2']->depth);

        $log = CollectionLog::query()->where('collection_type', CollectionLog::TYPE_COMMENTS)->sole();
        $this->assertSame(CollectionLog::STATUS_COMPLETED, $log->status);
        $this->assertSame(2, $log->comments_fetched);
        $this->assertStringContainsString('more-comment placeholder', (string) $log->notes);

        $this->assertSame(1, $provider->calls);
        $this->assertDatabaseCount('ai_analyses', 0);
        Http::assertNothingSent();
    }

    public function test_recollecting_updates_existing_comments_without_creating_duplicates(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'p1');
        $provider = $this->fakeProvider();
        $this->app->instance(RedditCommentProvider::class, $provider);
        $collector = app(RedditCommentCollector::class);

        $collector->collect($post);
        $second = $collector->collect($post->fresh());

        $this->assertSame(2, $second['fetched']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(2, $second['updated']);
        $this->assertDatabaseCount('reddit_comments', 2);
        $this->assertSame(2, $provider->calls);
    }

    public function test_missing_comment_url_fails_before_calling_the_provider(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'no-url', [
            'comment_url' => null,
        ]);
        $provider = $this->fakeProvider();
        $this->app->instance(RedditCommentProvider::class, $provider);

        try {
            app(RedditCommentCollector::class)->collect($post);
            $this->fail('Expected a missing comment_url failure.');
        } catch (CommentCollectionException $exception) {
            $this->assertStringContainsString('comment_url', $exception->getMessage());
        }

        $post->refresh();
        $this->assertSame(0, $provider->calls);
        $this->assertSame(CommentCollectionStatus::Failed, $post->comments_collection_status);
        $this->assertStringContainsString('comment_url', (string) $post->comments_collection_error);
        $this->assertDatabaseCount('reddit_comments', 0);
        $this->assertDatabaseCount('ai_analyses', 0);
    }

    public function test_collection_lock_prevents_simultaneous_processing(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'locked1');
        $provider = $this->fakeProvider();
        $this->app->instance(RedditCommentProvider::class, $provider);

        $lock = Cache::lock('reddit-comments:'.$post->getKey(), 30);
        $this->assertTrue($lock->get());

        try {
            app(RedditCommentCollector::class)->collect($post);
            $this->fail('Expected the collection lock to reject concurrent processing.');
        } catch (CommentCollectionException $exception) {
            $this->assertTrue($exception->retryable);
            $this->assertStringContainsString('already running', $exception->getMessage());
        } finally {
            $lock->release();
        }

        $this->assertSame(0, $provider->calls);
        $this->assertSame(CommentCollectionStatus::Pending, $post->fresh()->comments_collection_status);
        $this->assertSame(0, $post->fresh()->comment_collection_attempts);
        $this->assertDatabaseCount('reddit_comments', 0);
    }

    public function test_provider_failure_marks_the_post_failed_and_logs_the_error(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'p1');
        $provider = $this->fakeProvider(new CommentCollectionException('Provider unavailable.'));
        $this->app->instance(RedditCommentProvider::class, $provider);

        try {
            app(RedditCommentCollector::class)->collect($post);
            $this->fail('Expected comment collection to fail.');
        } catch (CommentCollectionException $exception) {
            $this->assertSame('Provider unavailable.', $exception->getMessage());
        }

        $post->refresh();
        $this->assertSame(CommentCollectionStatus::Failed, $post->comments_collection_status);
        $this->assertSame(1, $post->comment_collection_attempts);
        $this->assertNotNull($post->comments_collection_started_at);
        $this->assertStringContainsString('Provider unavailable.', (string) $post->comments_collection_error);
        $this->assertDatabaseCount('reddit_comments', 0);

        $log = CollectionLog::query()->where('collection_type', CollectionLog::TYPE_COMMENTS)->sole();
        $this->assertSame(CollectionLog::STATUS_FAILED, $log->status);
        $this->assertStringContainsString('Provider unavailable.', (string) $log->error_message);
        $this->assertDatabaseCount('ai_analyses', 0);
    }

    public function test_pending_collection_only_processes_eligible_posts(): void
    {
        Http::fake();

        $this->saveCommentSettings(['comments_wait_minutes' => 60]);

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $eligible = $this->createPost($subreddit, 'eligible', [
            'qualification_status' => PostQualificationStatus::Pending,
        ]);
        $recent = $this->createPost($subreddit, 'recent', [
            'first_fetched_at' => now(),
        ]);
        $noUrl = $this->createPost($subreddit, 'no-url', [
            'comment_url' => null,
        ]);
        $completed = $this->createPost($subreddit, 'completed', [
            'comments_collection_status' => CommentCollectionStatus::Completed,
        ]);

        $provider = $this->fakeProvider(payload: $this->payloadWithoutMore());
        $this->app->instance(RedditCommentProvider::class, $provider);

        $result = app(RedditCommentCollector::class)->collectPending();

        $this->assertSame(1, $result['posts']);
        $this->assertSame(1, $result['completed']);
        $this->assertSame(0, $result['partial']);
        $this->assertSame(2, $result['comments']);
        $this->assertSame(CommentCollectionStatus::Completed, $eligible->fresh()->comments_collection_status);
        $this->assertSame(CommentCollectionStatus::Pending, $recent->fresh()->comments_collection_status);
        $this->assertSame(CommentCollectionStatus::Pending, $noUrl->fresh()->comments_collection_status);
        $this->assertSame(CommentCollectionStatus::Completed, $completed->fresh()->comments_collection_status);
    }

    public function test_qualified_scope_skips_unqualified_posts(): void
    {
        Http::fake();

        config()->set('comments.scope', 'qualified');

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $qualified = $this->createPost($subreddit, 'qualified', [
            'qualified_at' => now()->subHour(),
            'qualification_status' => PostQualificationStatus::Qualified,
        ]);
        $unqualified = $this->createPost($subreddit, 'unqualified', [
            'qualified_at' => null,
            'qualification_status' => PostQualificationStatus::Pending,
        ]);

        $provider = $this->fakeProvider(payload: $this->payloadWithoutMore());
        $this->app->instance(RedditCommentProvider::class, $provider);

        $result = app(RedditCommentCollector::class)->collectPending();

        $this->assertSame(1, $result['posts']);
        $this->assertSame(CommentCollectionStatus::Completed, $qualified->fresh()->comments_collection_status);
        $this->assertSame(CommentCollectionStatus::Pending, $unqualified->fresh()->comments_collection_status);
    }

    public function test_an_unconfigured_provider_does_not_change_post_state(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'p1');
        $provider = $this->fakeProvider(configured: false);
        $this->app->instance(RedditCommentProvider::class, $provider);

        $this->expectException(CommentCollectionException::class);

        try {
            app(RedditCommentCollector::class)->collectPending();
        } finally {
            $post->refresh();
            $this->assertSame(CommentCollectionStatus::Pending, $post->comments_collection_status);
            $this->assertSame(0, $post->comment_collection_attempts);
        }
    }

    public function test_scheduled_command_respects_auto_toggle_and_interval(): void
    {
        Http::fake();
        Queue::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $this->createPost($subreddit, 'scheduled1');
        $provider = $this->fakeProvider(payload: $this->payloadWithoutMore());
        $this->app->instance(RedditCommentProvider::class, $provider);
        Cache::forget(CollectRedditComments::LAST_DISPATCH_CACHE_KEY);

        $this->saveCommentSettings(['comments_auto_enabled' => 0]);

        $this->artisan('reddit:collect-comments', ['--scheduled' => true])
            ->assertSuccessful();

        Queue::assertNothingPushed();

        $this->saveCommentSettings([
            'comments_auto_enabled' => 1,
            'comments_check_interval_minutes' => 10,
        ]);
        Cache::forget(CollectRedditComments::LAST_DISPATCH_CACHE_KEY);

        $this->artisan('reddit:collect-comments', ['--scheduled' => true])
            ->assertSuccessful();

        Queue::assertPushedTimes(CollectRedditPostComments::class, 1);

        $this->artisan('reddit:collect-comments', ['--scheduled' => true])
            ->assertSuccessful();

        Queue::assertPushedTimes(CollectRedditPostComments::class, 1);

        // Queue fake keeps the unique job lock for the first post. Add a new
        // eligible post so the interval test can observe a second dispatch.
        $this->createPost($subreddit, 'scheduled2');

        $this->travel(11)->minutes();

        $this->artisan('reddit:collect-comments', ['--scheduled' => true])
            ->assertSuccessful();

        Queue::assertPushedTimes(CollectRedditPostComments::class, 2);

        $this->saveCommentSettings(['comments_check_interval_minutes' => 1]);
        $this->createPost($subreddit, 'scheduled3');
        $this->travel(2)->minutes();

        $this->artisan('reddit:collect-comments', ['--scheduled' => true])
            ->assertSuccessful();

        Queue::assertPushedTimes(CollectRedditPostComments::class, 3);
    }

    public function test_waiting_time_settings_control_eligible_posts(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $oldPost = $this->createPost($subreddit, 'wait-old', [
            'first_fetched_at' => now()->subMinutes(45),
        ]);

        foreach ([0 => 1, 15 => 1, 30 => 1, 60 => 0, 120 => 0, 360 => 0, 720 => 0, 1440 => 0] as $wait => $expected) {
            $this->saveCommentSettings(['comments_wait_minutes' => $wait]);

            $this->assertSame(
                $expected,
                app(RedditCommentCollector::class)->eligibleQuery()->whereKey($oldPost->getKey())->count(),
                'Unexpected eligibility for wait '.$wait.' minutes.'
            );
        }

        $freshPost = $this->createPost($subreddit, 'wait-fresh', [
            'first_fetched_at' => now(),
        ]);

        $this->saveCommentSettings(['comments_wait_minutes' => 0]);

        $this->assertTrue(
            app(RedditCommentCollector::class)->eligibleQuery()->whereKey($freshPost->getKey())->exists()
        );
    }

    public function test_database_queue_worker_processes_one_unique_job(): void
    {
        Http::fake();
        Cache::flush();
        config()->set('queue.default', 'database');

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'worker1');
        $provider = $this->fakeProvider(payload: $this->payloadWithoutMore());
        $this->app->instance(RedditCommentProvider::class, $provider);

        CollectRedditPostComments::dispatch($post->getKey());
        CollectRedditPostComments::dispatch($post->getKey());

        $this->assertDatabaseCount('jobs', 1);

        $this->artisan('queue:work', ['--once' => true])
            ->assertSuccessful();

        $post->refresh();

        $this->assertSame(CommentCollectionStatus::Completed, $post->comments_collection_status);
        $this->assertSame(1, $post->comment_collection_attempts);
        $this->assertDatabaseCount('reddit_comments', 2);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertSame(1, $provider->calls);
        $this->assertDatabaseCount('ai_analyses', 0);
    }

    public function test_collection_command_respects_the_dispatch_batch_limit(): void
    {
        Http::fake();
        Queue::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        for ($index = 1; $index <= 3; $index++) {
            $this->createPost($subreddit, 'batch'.$index);
        }

        $this->app->instance(RedditCommentProvider::class, $this->fakeProvider());

        $this->artisan('reddit:collect-comments', ['--limit' => 2])
            ->expectsOutputToContain('Dispatched 2 comment collection job(s).')
            ->assertSuccessful();

        Queue::assertPushedTimes(CollectRedditPostComments::class, 2);
    }

    public function test_the_collection_command_dispatches_jobs_instead_of_collecting_synchronously(): void
    {
        Http::fake();
        Queue::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'command1');
        $provider = $this->fakeProvider(payload: $this->payloadWithoutMore());
        $this->app->instance(RedditCommentProvider::class, $provider);

        $this->artisan('reddit:collect-comments')
            ->expectsOutputToContain('Dispatched 1 comment collection job(s).')
            ->assertSuccessful();

        Queue::assertPushed(CollectRedditPostComments::class, function (CollectRedditPostComments $job) use ($post): bool {
            return $job->postId === $post->getKey() && $job->refresh === false;
        });
        $this->assertSame(0, $provider->calls);
        $this->assertSame(CommentCollectionStatus::Pending, $post->fresh()->comments_collection_status);
    }

    public function test_the_post_status_is_processing_while_the_provider_is_running(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'p1');
        $statusDuringFetch = null;
        $startedAtDuringFetch = null;
        $provider = $this->fakeProvider(
            payload: $this->payloadWithoutMore(),
            onFetch: function (RedditPost $post) use (&$statusDuringFetch, &$startedAtDuringFetch): void {
                $fresh = $post->fresh();
                $statusDuringFetch = $fresh->comments_collection_status;
                $startedAtDuringFetch = $fresh->comments_collection_started_at;
            }
        );
        $this->app->instance(RedditCommentProvider::class, $provider);

        app(RedditCommentCollector::class)->collect($post);

        $this->assertSame(CommentCollectionStatus::Processing, $statusDuringFetch);
        $this->assertNotNull($startedAtDuringFetch);
    }

    public function test_partial_collection_preserves_existing_comments_and_allows_retry(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'p1');
        RedditComment::query()->create([
            'post_id' => $post->getKey(),
            'reddit_comment_id' => 'c1',
            'parent_id' => 't3_p1',
            'author' => 'author1',
            'body' => 'Old saved body',
            'score' => 1,
            'link_id' => 't3_p1',
            'permalink' => '/r/SaaS/comments/p1/top/c1/',
            'depth' => 0,
            'reddit_created_at' => now()->subHour(),
            'fetched_at' => now()->subHour(),
        ]);

        $provider = $this->fakeProvider(payload: $this->payload());
        $this->app->instance(RedditCommentProvider::class, $provider);
        $collector = app(RedditCommentCollector::class);

        $collector->collect($post);
        $post->refresh();

        $this->assertSame(CommentCollectionStatus::Partial, $post->comments_collection_status);
        $this->assertDatabaseCount('reddit_comments', 2);
        $this->assertSame('Top-level comment', RedditComment::query()->where('reddit_comment_id', 'c1')->sole()->body);

        $provider2 = $this->fakeProvider(payload: $this->payloadWithoutMore());
        $this->app->instance(RedditCommentProvider::class, $provider2);
        app(RedditCommentCollector::class)->collect($post->fresh());
        $post->refresh();

        $this->assertSame(CommentCollectionStatus::Completed, $post->comments_collection_status);
        $this->assertSame(2, $post->comment_collection_attempts);
        $this->assertDatabaseCount('reddit_comments', 2);
        $this->assertDatabaseHas('reddit_comments', ['reddit_comment_id' => 'c1']);
        $this->assertDatabaseHas('reddit_comments', ['reddit_comment_id' => 'c2']);
    }

    public function test_failed_posts_are_retried_until_the_attempt_cap(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $retryable = $this->createPost($subreddit, 'retryable', [
            'comments_collection_status' => CommentCollectionStatus::Failed,
            'comment_collection_attempts' => 1,
            'comments_collection_error' => 'Previous provider error.',
        ]);
        $capped = $this->createPost($subreddit, 'capped', [
            'comments_collection_status' => CommentCollectionStatus::Failed,
            'comment_collection_attempts' => 3,
        ]);

        $provider = $this->fakeProvider(payload: $this->payloadWithoutMore());
        $this->app->instance(RedditCommentProvider::class, $provider);

        $result = app(RedditCommentCollector::class)->collectPending();

        $this->assertSame(1, $result['posts']);
        $this->assertSame(1, $result['completed']);
        $this->assertSame(1, $provider->calls);
        $this->assertSame(CommentCollectionStatus::Completed, $retryable->fresh()->comments_collection_status);
        $this->assertSame(2, $retryable->fresh()->comment_collection_attempts);
        $this->assertNull($retryable->fresh()->comments_collection_error);
        $this->assertSame(CommentCollectionStatus::Failed, $capped->fresh()->comments_collection_status);
        $this->assertSame(3, $capped->fresh()->comment_collection_attempts);
    }

    public function test_completed_posts_are_not_reprocessed_without_an_explicit_refresh(): void
    {
        Http::fake();
        Queue::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'p1', [
            'comments_collection_status' => CommentCollectionStatus::Completed,
            'comment_collection_attempts' => 1,
            'comments_collected_at' => now()->subHour(),
        ]);
        $provider = $this->fakeProvider(payload: $this->payloadWithoutMore());
        $this->app->instance(RedditCommentProvider::class, $provider);

        $this->assertSame(0, app(RedditCommentCollector::class)->collectPending()['posts']);
        $this->assertSame(0, $provider->calls);

        $this->artisan('reddit:collect-comments', ['--post' => $post->getKey()])
            ->expectsOutputToContain('already completed')
            ->assertFailed();

        $this->artisan('reddit:collect-comments', [
            '--post' => $post->getKey(),
            '--refresh' => true,
        ])
            ->expectsOutputToContain('Queued comment collection job for post '.$post->getKey().' with refresh.')
            ->assertSuccessful();

        Queue::assertPushed(CollectRedditPostComments::class, function (CollectRedditPostComments $job) use ($post): bool {
            return $job->postId === $post->getKey() && $job->refresh === true;
        });
        $this->assertSame(0, $provider->calls);

        (new CollectRedditPostComments($post->getKey(), true))->handle(app(RedditCommentCollector::class));

        $this->assertSame(1, $provider->calls);
        $this->assertSame(CommentCollectionStatus::Completed, $post->fresh()->comments_collection_status);
        $this->assertSame(1, $post->fresh()->comment_collection_attempts);
        $this->assertNull($post->fresh()->comments_collection_error);
    }

    public function test_the_job_is_unique_and_uses_rate_limiting_and_overlap_protection(): void
    {
        $job = new CollectRedditPostComments(42);

        $this->assertInstanceOf(ShouldBeUnique::class, $job);
        $this->assertSame('reddit-comments-post-42', $job->uniqueId());
        $this->assertSame(3, $job->tries);
        $this->assertSame([60, 300, 900], $job->backoff);
        $this->assertSame(120, $job->timeout);
        $this->assertCount(2, $job->middleware());
        $this->assertInstanceOf(RateLimited::class, $job->middleware()[0]);
        $this->assertInstanceOf(WithoutOverlapping::class, $job->middleware()[1]);
        $this->assertNotNull(app(RateLimiter::class)->limiter('reddit-comments'));
    }

    public function test_retryable_job_failure_is_rethrown_for_queue_retry(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'retry-job');
        $provider = $this->fakeProvider(
            new CommentCollectionException('Temporary provider outage.', true)
        );
        $this->app->instance(RedditCommentProvider::class, $provider);

        try {
            (new CollectRedditPostComments($post->getKey()))->handle(app(RedditCommentCollector::class));
            $this->fail('Expected the retryable job exception.');
        } catch (CommentCollectionException $exception) {
            $this->assertTrue($exception->retryable);
        }

        $post->refresh();
        $this->assertSame(CommentCollectionStatus::Failed, $post->comments_collection_status);
        $this->assertSame(1, $post->comment_collection_attempts);
        $this->assertStringContainsString('Temporary provider outage.', (string) $post->comments_collection_error);
    }

    public function test_the_job_collects_one_post_and_skips_completed_posts(): void
    {
        Http::fake();

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'job1');
        $completed = $this->createPost($subreddit, 'job2', [
            'comments_collection_status' => CommentCollectionStatus::Completed,
        ]);
        $provider = $this->fakeProvider(payload: $this->payloadWithoutMore());
        $this->app->instance(RedditCommentProvider::class, $provider);
        $collector = app(RedditCommentCollector::class);

        (new CollectRedditPostComments($post->getKey()))->handle($collector);
        (new CollectRedditPostComments($completed->getKey()))->handle($collector);

        $this->assertSame(1, $provider->calls);
        $this->assertSame(CommentCollectionStatus::Completed, $post->fresh()->comments_collection_status);
        $this->assertSame(CommentCollectionStatus::Completed, $completed->fresh()->comments_collection_status);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function saveCommentSettings(array $overrides = []): void
    {
        app(CommentCollectionSettings::class)->save(array_merge([
            'comments_auto_enabled' => 1,
            'comments_check_interval_minutes' => 10,
            'comments_wait_minutes' => 0,
        ], $overrides));
    }

    private function fakeProvider(
        ?Throwable $exception = null,
        bool $configured = true,
        ?array $payload = null,
        ?Closure $onFetch = null
    ): FakeRedditCommentProvider {
        return new FakeRedditCommentProvider(
            $payload ?? $this->payload(),
            $exception,
            $configured,
            $onFetch
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createPost(Subreddit $subreddit, string $redditId, array $overrides = []): RedditPost
    {
        return RedditPost::query()->create(array_merge([
            'subreddit_id' => $subreddit->getKey(),
            'reddit_id' => $redditId,
            'title' => 'Post '.$redditId,
            'selftext' => 'Body '.$redditId,
            'author' => 'author_'.$redditId,
            'score' => 10,
            'num_comments' => 2,
            'permalink' => '/r/SaaS/comments/'.$redditId.'/post/',
            'post_url' => 'https://www.reddit.com/r/SaaS/comments/'.$redditId.'/post/',
            'comment_url' => 'https://www.reddit.com/r/SaaS/comments/'.$redditId.'/post/.json',
            'reddit_created_at' => now()->subDay(),
            'first_fetched_at' => now()->subDay(),
            'last_fetched_at' => now()->subDay(),
            'qualification_status' => PostQualificationStatus::Qualified,
            'qualified_at' => now()->subHours(2),
            'comments_collection_status' => CommentCollectionStatus::Pending,
            'comment_collection_attempts' => 0,
        ], $overrides));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function payloadWithoutMore(): array
    {
        $payload = $this->payload();
        $payload[1]['data']['children'] = array_values(array_filter(
            $payload[1]['data']['children'],
            static fn (array $child): bool => ($child['kind'] ?? null) !== 'more'
        ));

        return $payload;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function payload(): array
    {
        return [
            ['kind' => 'Listing', 'data' => ['children' => [
                ['kind' => 't3', 'data' => ['id' => 'p1']],
            ]]],
            ['kind' => 'Listing', 'data' => ['children' => [
                [
                    'kind' => 't1',
                    'data' => [
                        'id' => 'c1',
                        'parent_id' => 't3_p1',
                        'author' => 'author1',
                        'body' => 'Top-level comment',
                        'score' => 8,
                        'link_id' => 't3_p1',
                        'permalink' => '/r/SaaS/comments/p1/top/c1/',
                        'created_utc' => 1700000000,
                        'replies' => [
                            'kind' => 'Listing',
                            'data' => ['children' => [
                                [
                                    'kind' => 't1',
                                    'data' => [
                                        'id' => 'c2',
                                        'parent_id' => 't1_c1',
                                        'author' => 'author2',
                                        'body' => 'Nested reply',
                                        'score' => 3,
                                        'link_id' => 't3_p1',
                                        'permalink' => '/r/SaaS/comments/p1/top/c2/',
                                        'created_utc' => 1700000100,
                                    ],
                                ],
                            ]],
                        ],
                    ],
                ],
                [
                    'kind' => 'more',
                    'data' => [
                        'children' => ['c3'],
                        'parent_id' => 't3_p1',
                        'count' => 1,
                    ],
                ],
            ]]],
        ];
    }
}

class FakeRedditCommentProvider implements RedditCommentProvider
{
    public int $calls = 0;

    /**
     * @param  list<array<string, mixed>>  $payload
     */
    public function __construct(
        private readonly array $payload,
        private readonly ?Throwable $exception = null,
        private readonly bool $configured = true,
        private readonly ?Closure $onFetch = null
    ) {}

    public function fetch(RedditPost $post): array
    {
        $this->calls++;

        if ($this->onFetch !== null) {
            ($this->onFetch)($post);
        }

        if ($this->exception !== null) {
            throw $this->exception;
        }

        return $this->payload;
    }

    public function isConfigured(): bool
    {
        return $this->configured;
    }

    public function name(): string
    {
        return 'fake';
    }
}
