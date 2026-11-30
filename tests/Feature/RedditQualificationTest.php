<?php

namespace Tests\Feature;

use App\Enums\CommentCollectionStatus;
use App\Enums\PostQualificationStatus;
use App\Models\RedditPost;
use App\Models\Subreddit;
use App\Services\Reddit\PostQualificationService;
use App\Services\Reddit\PostQualificationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RedditQualificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_engagement_thresholds_are_required_for_qualification(): void
    {
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $qualifying = $this->createPost($subreddit, 'q1', 5, 5);
        $lowComments = $this->createPost($subreddit, 'q2', 5, 4);
        $lowScore = $this->createPost($subreddit, 'q3', 4, 5);
        $lowBoth = $this->createPost($subreddit, 'q4', 4, 4);

        $newlyQualified = app(PostQualificationService::class)->qualify($subreddit);

        $this->assertSame(1, $newlyQualified);
        $this->assertSame(PostQualificationStatus::Qualified, $qualifying->fresh()->qualification_status);
        $this->assertNotNull($qualifying->fresh()->qualified_at);
        $this->assertSame(PostQualificationStatus::Pending, $lowComments->fresh()->qualification_status);
        $this->assertSame(PostQualificationStatus::Pending, $lowScore->fresh()->qualification_status);
        $this->assertSame(PostQualificationStatus::Pending, $lowBoth->fresh()->qualification_status);
        $this->assertDatabaseCount('ai_analyses', 0);
    }

    #[DataProvider('adminThresholdScenarios')]
    public function test_admin_threshold_scenarios(
        int $minUpvotes,
        int $minComments,
        int $score,
        int $numComments,
        PostQualificationStatus $expected
    ): void {
        app(PostQualificationSettings::class)->save([
            'qualification_min_upvotes' => $minUpvotes,
            'qualification_min_comments' => $minComments,
        ]);

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'scenario', $score, $numComments);

        $newlyQualified = app(PostQualificationService::class)->qualify($subreddit);

        $post->refresh();

        $this->assertSame($expected, $post->qualification_status);

        if ($expected === PostQualificationStatus::Qualified) {
            $this->assertSame(1, $newlyQualified);
            $this->assertNotNull($post->qualified_at);
        } else {
            $this->assertSame(0, $newlyQualified);
            $this->assertNull($post->qualified_at);
        }
    }

    /**
     * @return array<string, array{int, int, int, int, PostQualificationStatus}>
     */
    public static function adminThresholdScenarios(): array
    {
        return [
            'scenario 1: 5/5 settings, 10 upvotes and 8 comments' => [
                5, 5, 10, 8, PostQualificationStatus::Qualified,
            ],
            'scenario 2: 20/10 settings, 25 upvotes and 15 comments' => [
                20, 10, 25, 15, PostQualificationStatus::Qualified,
            ],
            'scenario 3: 20/10 settings, 15 upvotes and 25 comments' => [
                20, 10, 15, 25, PostQualificationStatus::Pending,
            ],
            'scenario 4: 50/30 settings, 45 upvotes and 20 comments' => [
                50, 30, 45, 20, PostQualificationStatus::Pending,
            ],
        ];
    }

    #[DataProvider('thresholdMatrixScenarios')]
    public function test_threshold_matrix(
        int $minUpvotes,
        int $minComments,
        int $score,
        int $numComments,
        PostQualificationStatus $expected
    ): void {
        app(PostQualificationSettings::class)->save([
            'qualification_min_upvotes' => $minUpvotes,
            'qualification_min_comments' => $minComments,
        ]);

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'matrix', $score, $numComments);

        app(PostQualificationService::class)->qualify($subreddit);

        $this->assertSame($expected, $post->fresh()->qualification_status);
    }

    /**
     * @return array<string, array{int, int, int, int, PostQualificationStatus}>
     */
    public static function thresholdMatrixScenarios(): array
    {
        return [
            '5/5 both thresholds met' => [5, 5, 5, 5, PostQualificationStatus::Qualified],
            '5/5 only upvotes met' => [5, 5, 10, 4, PostQualificationStatus::Pending],
            '5/5 only comments met' => [5, 5, 4, 10, PostQualificationStatus::Pending],
            '5/5 neither threshold met' => [5, 5, 4, 4, PostQualificationStatus::Pending],
            '10/20 both thresholds met' => [10, 20, 10, 20, PostQualificationStatus::Qualified],
            '10/20 only upvotes met' => [10, 20, 10, 19, PostQualificationStatus::Pending],
            '10/20 only comments met' => [10, 20, 9, 20, PostQualificationStatus::Pending],
            '10/20 neither threshold met' => [10, 20, 9, 19, PostQualificationStatus::Pending],
            '50/30 both thresholds met' => [50, 30, 50, 30, PostQualificationStatus::Qualified],
            '50/30 only upvotes met' => [50, 30, 50, 29, PostQualificationStatus::Pending],
            '50/30 only comments met' => [50, 30, 49, 30, PostQualificationStatus::Pending],
            '50/30 neither threshold met' => [50, 30, 49, 29, PostQualificationStatus::Pending],
        ];
    }

    public function test_dynamic_thresholds_control_qualification(): void
    {
        app(PostQualificationSettings::class)->save([
            'qualification_min_upvotes' => 10,
            'qualification_min_comments' => 15,
        ]);

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $qualifying = $this->createPost($subreddit, 'q1', 10, 15);
        $highUpvotes = $this->createPost($subreddit, 'q2', 20, 14);
        $highComments = $this->createPost($subreddit, 'q3', 9, 30);
        $aboveBoth = $this->createPost($subreddit, 'q4', 11, 16);

        $newlyQualified = app(PostQualificationService::class)->qualify($subreddit);

        $this->assertSame(2, $newlyQualified);
        $this->assertSame(PostQualificationStatus::Qualified, $qualifying->fresh()->qualification_status);
        $this->assertSame(PostQualificationStatus::Qualified, $aboveBoth->fresh()->qualification_status);
        $this->assertSame(PostQualificationStatus::Pending, $highUpvotes->fresh()->qualification_status);
        $this->assertSame(PostQualificationStatus::Pending, $highComments->fresh()->qualification_status);
    }

    public function test_zero_thresholds_allow_zero_metric_posts_to_qualify(): void
    {
        app(PostQualificationSettings::class)->save([
            'qualification_min_upvotes' => 0,
            'qualification_min_comments' => 0,
        ]);

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'zero1', 0, 0);

        $newlyQualified = app(PostQualificationService::class)->qualify($subreddit);

        $this->assertSame(1, $newlyQualified);
        $this->assertSame(PostQualificationStatus::Qualified, $post->fresh()->qualification_status);
    }

    public function test_qualification_always_reads_the_latest_saved_settings(): void
    {
        $settings = app(PostQualificationSettings::class);
        $settings->save([
            'qualification_min_upvotes' => 5,
            'qualification_min_comments' => 5,
        ]);

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $first = $this->createPost($subreddit, 'first', 10, 10);
        $service = app(PostQualificationService::class);

        $this->assertSame(1, $service->qualify($subreddit));
        $this->assertSame(PostQualificationStatus::Qualified, $first->fresh()->qualification_status);

        $settings->save([
            'qualification_min_upvotes' => 20,
            'qualification_min_comments' => 20,
        ]);

        $second = $this->createPost($subreddit, 'second', 10, 10);

        $this->assertSame(0, $service->qualify($subreddit));
        $this->assertSame(PostQualificationStatus::Pending, $second->fresh()->qualification_status);

        $settings->save([
            'qualification_min_upvotes' => 5,
            'qualification_min_comments' => 5,
        ]);

        $this->assertSame(1, $service->qualify($subreddit));
        $this->assertSame(PostQualificationStatus::Qualified, $second->fresh()->qualification_status);
    }

    public function test_pending_recheck_uses_dynamic_thresholds(): void
    {
        app(PostQualificationSettings::class)->save([
            'qualification_min_upvotes' => 10,
            'qualification_min_comments' => 15,
        ]);

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'p1', 9, 14);

        $post->forceFill(['score' => 10, 'num_comments' => 15])->save();

        $checked = app(PostQualificationService::class)->recheckPending($subreddit);

        $post->refresh();

        $this->assertSame(1, $checked);
        $this->assertSame(PostQualificationStatus::Qualified, $post->qualification_status);
        $this->assertNotNull($post->pending_rechecked_at);
    }

    public function test_pending_post_is_rechecked_and_qualified_when_stored_metrics_improve(): void
    {
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'p1', 4, 4);

        $post->forceFill(['score' => 6, 'num_comments' => 7])->save();

        $checked = app(PostQualificationService::class)->recheckPending($subreddit);

        $post->refresh();

        $this->assertSame(1, $checked);
        $this->assertSame(6, $post->score);
        $this->assertSame(7, $post->num_comments);
        $this->assertSame(PostQualificationStatus::Qualified, $post->qualification_status);
        $this->assertNotNull($post->qualified_at);
        $this->assertNotNull($post->pending_rechecked_at);
        $this->assertSame(CommentCollectionStatus::Pending, $post->comments_collection_status);
        $this->assertDatabaseCount('ai_analyses', 0);
    }

    public function test_pending_post_stays_pending_when_it_still_fails_a_threshold(): void
    {
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'p1', 4, 4);

        $post->forceFill(['score' => 50, 'num_comments' => 4])->save();

        $checked = app(PostQualificationService::class)->recheckPending($subreddit);

        $post->refresh();

        $this->assertSame(1, $checked);
        $this->assertSame(50, $post->score);
        $this->assertSame(4, $post->num_comments);
        $this->assertSame(PostQualificationStatus::Pending, $post->qualification_status);
        $this->assertNull($post->qualified_at);
        $this->assertNotNull($post->pending_rechecked_at);
    }

    public function test_pending_rechecking_is_bounded_by_configuration(): void
    {
        config()->set('reddit.pending_recheck_max_posts', 1);

        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $first = $this->createPost($subreddit, 'p1', 5, 5);
        $second = $this->createPost($subreddit, 'p2', 5, 5);

        $checked = app(PostQualificationService::class)->recheckPending($subreddit);

        $this->assertSame(1, $checked);
        $this->assertSame(1, RedditPost::query()
            ->whereIn('id', [$first->getKey(), $second->getKey()])
            ->where('qualification_status', PostQualificationStatus::Qualified->value)
            ->count());
    }

    public function test_pending_recheck_command_processes_active_subreddits(): void
    {
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'p1', 5, 5);

        $this->artisan('reddit:recheck-pending-posts')
            ->expectsOutputToContain('Rechecked 1 pending post(s)')
            ->assertSuccessful();

        $post->refresh();

        $this->assertSame(PostQualificationStatus::Qualified, $post->qualification_status);
        $this->assertNotNull($post->pending_rechecked_at);
    }

    private function createPost(
        Subreddit $subreddit,
        string $redditId,
        int $score,
        int $numComments,
    ): RedditPost {
        return RedditPost::query()->create([
            'subreddit_id' => $subreddit->getKey(),
            'reddit_id' => $redditId,
            'title' => 'Post '.$redditId,
            'selftext' => 'Body '.$redditId,
            'score' => $score,
            'num_comments' => $numComments,
            'permalink' => "/r/SaaS/comments/{$redditId}/post/",
            'post_url' => "https://www.reddit.com/r/SaaS/comments/{$redditId}/post/",
            'reddit_created_at' => now()->subDay(),
            'first_fetched_at' => now()->subHours(3),
            'last_fetched_at' => now()->subHours(3),
            'qualification_status' => PostQualificationStatus::Pending,
            'comments_collection_status' => CommentCollectionStatus::Pending,
        ]);
    }
}
