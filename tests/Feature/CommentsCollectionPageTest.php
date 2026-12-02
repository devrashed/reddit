<?php

namespace Tests\Feature;

use App\Enums\CommentCollectionStatus;
use App\Jobs\CollectRedditPostComments;
use App\Models\RedditComment;
use App\Models\RedditPost;
use App\Models\Subreddit;
use App\Models\User;
use App\Services\Reddit\CommentCollectionSettings;
use App\Services\Reddit\RedditCommentCollector;
use App\Services\Reddit\RedditOAuthCommentProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\BuildsRedditPostPayloads;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class CommentsCollectionPageTest extends TestCase
{
    use BuildsRedditPostPayloads;
    use InteractsWithAdmins;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('comments.provider', RedditOAuthCommentProvider::class);
        config()->set('comments.reddit_oauth.client_id', 'test-client');
        config()->set('comments.reddit_oauth.client_secret', 'test-secret');
    }

    public function test_guests_and_non_admins_cannot_access_comments_collection(): void
    {
        $this->get(route('admin.comments-collection.index'))->assertRedirect('/login');

        $user = User::factory()->create();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'retry1');

        $this->actingAs($user)
            ->get(route('admin.comments-collection.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.comments-collection.retry', $post))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.comments-collection.collect', $post))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('admin.comments-collection.status', $post))
            ->assertForbidden();
    }

    public function test_the_page_displays_post_collection_fields_and_actions(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $failed = $this->createPost($subreddit, 'failed1', [
            'title' => 'Failed collection post',
            'num_comments' => 12,
            'comments_collection_status' => CommentCollectionStatus::Failed,
            'comments_collected_at' => now()->subHour(),
            'comment_collection_attempts' => 2,
            'comments_collection_error' => 'Provider returned HTTP 429.',
        ]);
        $completed = $this->createPost($subreddit, 'completed1', [
            'title' => 'Completed collection post',
            'comments_collection_status' => CommentCollectionStatus::Completed,
            'comments_collected_at' => now()->subMinutes(5),
            'comment_collection_attempts' => 1,
        ]);
        $pending = $this->createPost($subreddit, 'pending1', [
            'title' => 'Pending collection post',
            'comments_collection_status' => CommentCollectionStatus::Pending,
        ]);

        $this->createComment($failed, 'comment1');
        $this->createComment($failed, 'comment2');
        $this->createComment($failed, 'comment3');
        $this->createComment($completed, 'comment4');

        $response = $this->actingAs($admin)
            ->get(route('admin.comments-collection.index'));

        $response->assertOk()
            ->assertSee('Comments Collection')
            ->assertSee('Original Comments')
            ->assertSee('Collected')
            ->assertSee('Last Collection')
            ->assertSee('Attempts')
            ->assertSee('Failed collection post')
            ->assertSee('Completed collection post')
            ->assertSee('r/SaaS')
            ->assertSee('Provider returned HTTP 429.')
            ->assertSee('Collect Comments')
            ->assertSee('Retry Collection')
            ->assertSee('Recollect Comments')
            ->assertSee('Error')
            ->assertSee('data-manual-collect', false)
            ->assertSee('data-manual-collect-form', false)
            ->assertSee('data-collection-error=', false)
            ->assertSee('collectionErrorModal', false)
            ->assertSee(route('admin.reddit-posts.show', $failed).'#comments', false);

        $posts = $response->viewData('posts');
        $failedRow = $posts->firstWhere('id', $failed->getKey());
        $completedRow = $posts->firstWhere('id', $completed->getKey());

        $this->assertSame(12, $failedRow->num_comments);
        $this->assertSame(3, $failedRow->comments_count);
        $this->assertSame(2, $failedRow->comment_collection_attempts);
        $this->assertNotNull($failedRow->comments_collected_at);
        $this->assertSame(1, $completedRow->comments_count);
        $this->assertSame(CommentCollectionStatus::Failed, $failedRow->comments_collection_status);
        $this->assertSame(CommentCollectionStatus::Completed, $completedRow->comments_collection_status);
        $this->assertSame(CommentCollectionStatus::Pending, $pending->fresh()->comments_collection_status);
    }

    public function test_status_filters_show_only_matching_posts(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $posts = [
            CommentCollectionStatus::Pending->value => $this->createPost($subreddit, 'pending1', [
                'title' => 'Pending filter post',
                'comments_collection_status' => CommentCollectionStatus::Pending,
            ]),
            CommentCollectionStatus::Processing->value => $this->createPost($subreddit, 'processing1', [
                'title' => 'Processing filter post',
                'comments_collection_status' => CommentCollectionStatus::Processing,
            ]),
            CommentCollectionStatus::Completed->value => $this->createPost($subreddit, 'completed1', [
                'title' => 'Completed filter post',
                'comments_collection_status' => CommentCollectionStatus::Completed,
            ]),
            CommentCollectionStatus::Partial->value => $this->createPost($subreddit, 'partial1', [
                'title' => 'Partial filter post',
                'comments_collection_status' => CommentCollectionStatus::Partial,
                'comments_collection_error' => 'Some comments were not expanded.',
            ]),
            CommentCollectionStatus::Failed->value => $this->createPost($subreddit, 'failed1', [
                'title' => 'Failed filter post',
                'comments_collection_status' => CommentCollectionStatus::Failed,
                'comments_collection_error' => 'Provider failed.',
            ]),
        ];

        foreach ($posts as $status => $post) {
            $response = $this->actingAs($admin)
                ->get(route('admin.comments-collection.index', ['status' => $status]));

            $response->assertOk()->assertSee($post->title);

            foreach ($posts as $otherStatus => $otherPost) {
                if ($otherStatus !== $status) {
                    $response->assertDontSee($otherPost->title);
                }
            }
        }
    }

    public function test_failed_and_partial_posts_can_be_retried(): void
    {
        Queue::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        foreach ([CommentCollectionStatus::Failed, CommentCollectionStatus::Partial] as $index => $status) {
            $post = $this->createPost($subreddit, 'retry'.$index, [
                'comments_collection_status' => $status,
                'comments_collection_error' => 'Temporary error.',
            ]);

            $this->actingAs($admin)
                ->from(route('admin.comments-collection.index'))
                ->post(route('admin.comments-collection.retry', $post))
                ->assertRedirect(route('admin.comments-collection.index'))
                ->assertSessionHas('success');

            Queue::assertPushed(CollectRedditPostComments::class, function (CollectRedditPostComments $job) use ($post): bool {
                return $job->postId === $post->getKey() && $job->refresh === true;
            });
        }
    }

    public function test_manual_collect_queues_the_same_job_for_eligible_posts(): void
    {
        Queue::fake();

        app(CommentCollectionSettings::class)->save([
            'comments_auto_enabled' => 0,
            'comments_check_interval_minutes' => 10,
            'comments_wait_minutes' => 60,
        ]);

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        foreach ([
            CommentCollectionStatus::Pending,
            CommentCollectionStatus::Failed,
            CommentCollectionStatus::Partial,
        ] as $index => $status) {
            $post = $this->createPost($subreddit, 'manual'.$index, [
                'comments_collection_status' => $status,
            ]);

            $this->actingAs($admin)
                ->from(route('admin.comments-collection.index'))
                ->post(route('admin.comments-collection.collect', $post), ['refresh' => 1])
                ->assertRedirect(route('admin.comments-collection.index'))
                ->assertSessionHas('success');

            Queue::assertPushed(CollectRedditPostComments::class, function (CollectRedditPostComments $job) use ($post): bool {
                return $job->postId === $post->getKey() && $job->refresh === true;
            });
        }
    }

    public function test_manual_collect_ajax_response_queues_the_job_and_returns_queued_state(): void
    {
        Queue::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'ajax-collect1');

        $this->actingAs($admin)
            ->postJson(route('admin.comments-collection.collect', $post), ['refresh' => 1])
            ->assertOk()
            ->assertJsonPath('queued', true)
            ->assertJsonPath('post_id', $post->getKey())
            ->assertJsonPath('status_label', 'Processing')
            ->assertJsonStructure(['message', 'badge_class']);

        Queue::assertPushed(CollectRedditPostComments::class, function (CollectRedditPostComments $job) use ($post): bool {
            return $job->postId === $post->getKey() && $job->refresh === true;
        });
    }

    public function test_collection_status_endpoint_returns_ajax_refresh_data(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'status1', [
            'comments_collection_status' => CommentCollectionStatus::Failed,
            'comment_collection_attempts' => 2,
            'comments_collected_at' => now()->subMinutes(10),
            'comments_collection_error' => 'Provider failed with HTTP 500.',
        ]);
        $this->createComment($post, 'status-comment1');

        $response = $this->actingAs($admin)
            ->getJson(route('admin.comments-collection.status', $post))
            ->assertOk()
            ->assertJsonPath('status', 'failed')
            ->assertJsonPath('label', 'Failed')
            ->assertJsonPath('attempts', 2)
            ->assertJsonPath('terminal', true);

        $this->assertStringContainsString('Retry Collection', (string) $response->json('button_html'));
        $this->assertStringContainsString('Failed', (string) $response->json('status_html'));
    }

    public function test_manual_collection_bypasses_waiting_period_immediately_after_import(): void
    {
        Queue::fake();

        app(CommentCollectionSettings::class)->save([
            'comments_auto_enabled' => 1,
            'comments_check_interval_minutes' => 10,
            'comments_wait_minutes' => 1440,
        ]);

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('fresh-import1'),
                ]),
            ])
            ->assertOk();

        $post = RedditPost::query()->where('reddit_id', 'fresh-import1')->sole();

        $this->assertFalse(
            app(RedditCommentCollector::class)->eligibleQuery()->whereKey($post->getKey())->exists()
        );

        $this->actingAs($admin)
            ->postJson(route('admin.comments-collection.collect', $post), ['refresh' => 1])
            ->assertOk()
            ->assertJsonPath('queued', true);

        Queue::assertPushed(CollectRedditPostComments::class, function (CollectRedditPostComments $job) use ($post): bool {
            return $job->postId === $post->getKey() && $job->refresh === true;
        });
    }

    public function test_manual_collect_requires_refresh_for_completed_posts_and_blocks_processing_posts(): void
    {
        Queue::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $completed = $this->createPost($subreddit, 'completed1', [
            'comments_collection_status' => CommentCollectionStatus::Completed,
        ]);
        $processing = $this->createPost($subreddit, 'processing1', [
            'comments_collection_status' => CommentCollectionStatus::Processing,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.comments-collection.index'))
            ->post(route('admin.comments-collection.collect', $completed))
            ->assertRedirect(route('admin.comments-collection.index'))
            ->assertSessionHas('error');

        Queue::assertNothingPushed();

        $this->actingAs($admin)
            ->from(route('admin.comments-collection.index'))
            ->post(route('admin.comments-collection.collect', $completed), ['refresh' => 1])
            ->assertSessionHas('success');

        Queue::assertPushed(CollectRedditPostComments::class, function (CollectRedditPostComments $job) use ($completed): bool {
            return $job->postId === $completed->getKey() && $job->refresh === true;
        });

        Queue::fake();

        $this->actingAs($admin)
            ->from(route('admin.comments-collection.index'))
            ->post(route('admin.comments-collection.collect', $processing), ['refresh' => 1])
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
    }

    public function test_ajax_manual_collect_rejects_a_processing_post_without_queueing(): void
    {
        Queue::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'processing1', [
            'comments_collection_status' => CommentCollectionStatus::Processing,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.comments-collection.collect', $post), ['refresh' => 1])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Comments are already being collected for this post.');

        Queue::assertNothingPushed();
    }

    public function test_manual_collect_is_blocked_without_provider_credentials(): void
    {
        Queue::fake();

        config()->set('comments.reddit_oauth.client_id', null);
        config()->set('comments.reddit_oauth.client_secret', null);

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'pending1');

        $this->actingAs($admin)
            ->from(route('admin.comments-collection.index'))
            ->post(route('admin.comments-collection.collect', $post), ['refresh' => 1])
            ->assertRedirect(route('admin.comments-collection.index'))
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
    }

    public function test_completed_posts_cannot_be_retried_but_can_be_recollected(): void
    {
        Queue::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'completed1', [
            'comments_collection_status' => CommentCollectionStatus::Completed,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.comments-collection.index'))
            ->post(route('admin.comments-collection.retry', $post))
            ->assertRedirect(route('admin.comments-collection.index'))
            ->assertSessionHas('error');

        Queue::assertNothingPushed();

        $this->actingAs($admin)
            ->from(route('admin.comments-collection.index'))
            ->post(route('admin.comments-collection.recollect', $post))
            ->assertRedirect(route('admin.comments-collection.index'))
            ->assertSessionHas('success');

        Queue::assertPushed(CollectRedditPostComments::class, function (CollectRedditPostComments $job) use ($post): bool {
            return $job->postId === $post->getKey() && $job->refresh === true;
        });
    }

    public function test_non_completed_posts_cannot_be_recollected(): void
    {
        Queue::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'failed1', [
            'comments_collection_status' => CommentCollectionStatus::Failed,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.comments-collection.index'))
            ->post(route('admin.comments-collection.recollect', $post))
            ->assertRedirect(route('admin.comments-collection.index'))
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
    }

    public function test_actions_are_blocked_when_the_provider_is_not_configured(): void
    {
        Queue::fake();

        config()->set('comments.reddit_oauth.client_id', null);
        config()->set('comments.reddit_oauth.client_secret', null);

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = $this->createPost($subreddit, 'failed1', [
            'comments_collection_status' => CommentCollectionStatus::Failed,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.comments-collection.index'))
            ->assertOk()
            ->assertSee('Approved Reddit API credentials are not configured.');

        $this->actingAs($admin)
            ->from(route('admin.comments-collection.index'))
            ->post(route('admin.comments-collection.retry', $post))
            ->assertRedirect(route('admin.comments-collection.index'))
            ->assertSessionHas('error');

        Queue::assertNothingPushed();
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
            'num_comments' => 5,
            'permalink' => '/r/SaaS/comments/'.$redditId.'/post/',
            'post_url' => 'https://www.reddit.com/r/SaaS/comments/'.$redditId.'/post/',
            'comment_url' => 'https://www.reddit.com/r/SaaS/comments/'.$redditId.'/post/.json',
            'reddit_created_at' => now()->subDay(),
            'first_fetched_at' => now()->subDay(),
            'last_fetched_at' => now()->subDay(),
            'comments_collection_status' => CommentCollectionStatus::Pending,
            'comment_collection_attempts' => 0,
        ], $overrides));
    }

    private function createComment(RedditPost $post, string $redditId): RedditComment
    {
        return RedditComment::query()->create([
            'post_id' => $post->getKey(),
            'reddit_comment_id' => $redditId,
            'parent_id' => 't3_'.$post->reddit_id,
            'author' => 'comment_author',
            'body' => 'Comment body '.$redditId,
            'score' => 3,
            'link_id' => 't3_'.$post->reddit_id,
            'permalink' => '/r/SaaS/comments/'.$post->reddit_id.'/post/'.$redditId.'/',
            'depth' => 0,
            'reddit_created_at' => now()->subHour(),
            'fetched_at' => now(),
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $children
     */
    private function listing(array $children): string
    {
        return json_encode([
            'kind' => 'Listing',
            'data' => [
                'after' => null,
                'children' => $children,
            ],
        ], JSON_THROW_ON_ERROR);
    }
}
