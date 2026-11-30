<?php

namespace Tests\Feature;

use App\Enums\CommentCollectionStatus;
use App\Enums\PostQualificationStatus;
use App\Models\AiAnalysis;
use App\Models\RedditPost;
use App\Models\Subreddit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsRedditPostPayloads;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class WorkflowPreservationTest extends TestCase
{
    use BuildsRedditPostPayloads;
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_import_does_not_trigger_deepseek_analysis(): void
    {
        Http::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('p1', ['score' => 10, 'num_comments' => 10]),
                ]),
            ])
            ->assertOk();

        $this->assertDatabaseCount('ai_analyses', 0);
        Http::assertNothingSent();
    }

    public function test_imported_posts_follow_the_existing_qualification_and_comment_status_workflow(): void
    {
        Http::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('qualified1', ['score' => 5, 'num_comments' => 5]),
                    $this->postChild('low-comments', ['score' => 5, 'num_comments' => 4]),
                    $this->postChild('low-score', ['score' => 4, 'num_comments' => 5]),
                ]),
            ])
            ->assertOk();

        $qualified = RedditPost::query()->where('reddit_id', 'qualified1')->sole();
        $lowComments = RedditPost::query()->where('reddit_id', 'low-comments')->sole();
        $lowScore = RedditPost::query()->where('reddit_id', 'low-score')->sole();

        $this->assertSame(PostQualificationStatus::Qualified, $qualified->qualification_status);
        $this->assertNotNull($qualified->qualified_at);
        $this->assertSame(PostQualificationStatus::Pending, $lowComments->qualification_status);
        $this->assertSame(PostQualificationStatus::Pending, $lowScore->qualification_status);

        foreach ([$qualified, $lowComments, $lowScore] as $post) {
            $this->assertSame(CommentCollectionStatus::Pending, $post->comments_collection_status);
            $this->assertNull($post->comments_collected_at);
        }

        $this->assertDatabaseCount('ai_analyses', 0);
        Http::assertNothingSent();
    }

    public function test_pending_rechecking_still_qualifies_imported_posts(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('pending1', ['score' => 4, 'num_comments' => 4]),
                ]),
            ])
            ->assertOk();

        $post = RedditPost::query()->where('reddit_id', 'pending1')->sole();
        $this->assertSame(PostQualificationStatus::Pending, $post->qualification_status);

        $post->forceFill(['score' => 5, 'num_comments' => 5])->save();

        $this->artisan('reddit:recheck-pending-posts')
            ->expectsOutputToContain('Rechecked 1 pending post(s)')
            ->assertSuccessful();

        $post->refresh();

        $this->assertSame(PostQualificationStatus::Qualified, $post->qualification_status);
        $this->assertNotNull($post->qualified_at);
        $this->assertNotNull($post->pending_rechecked_at);
        $this->assertDatabaseCount('ai_analyses', 0);
    }

    public function test_existing_posts_and_cached_ai_reports_survive_an_import(): void
    {
        Http::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $existingPost = RedditPost::query()->create([
            'subreddit_id' => $subreddit->getKey(),
            'reddit_id' => 'existing1',
            'title' => 'Existing analyzed post',
            'selftext' => 'Existing content',
            'author' => 'existing_author',
            'score' => 12,
            'num_comments' => 7,
            'permalink' => '/r/SaaS/comments/existing1/post/',
            'post_url' => 'https://www.reddit.com/r/SaaS/comments/existing1/post/',
            'reddit_created_at' => now()->subDays(2),
            'first_fetched_at' => now()->subDays(2),
            'last_fetched_at' => now()->subDay(),
            'qualification_status' => PostQualificationStatus::Qualified,
            'qualified_at' => now()->subDay(),
            'comments_collection_status' => CommentCollectionStatus::Completed,
            'comments_collected_at' => now()->subDay(),
        ]);

        $analysis = AiAnalysis::query()->create([
            'post_id' => $existingPost->getKey(),
            'provider' => 'deepseek',
            'model' => 'deepseek-chat',
            'analysis_type' => 'business_opportunity',
            'analysis_status' => 'completed',
            'version' => 1,
            'analysis_result' => ['main_pain_point' => 'Cached report result'],
            'analyzed_at' => now()->subDay(),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('new1', ['score' => 5, 'num_comments' => 5]),
                ]),
            ])
            ->assertOk();

        $this->assertDatabaseHas('reddit_posts', [
            'id' => $existingPost->getKey(),
            'reddit_id' => 'existing1',
            'title' => 'Existing analyzed post',
        ]);
        $this->assertDatabaseHas('ai_analyses', [
            'id' => $analysis->getKey(),
            'post_id' => $existingPost->getKey(),
            'analysis_status' => 'completed',
            'version' => 1,
        ]);
        $this->assertSame(
            ['main_pain_point' => 'Cached report result'],
            $analysis->fresh()->analysis_result
        );
        $this->assertDatabaseCount('ai_analyses', 1);
        $this->assertDatabaseHas('reddit_posts', ['reddit_id' => 'new1']);
        Http::assertNothingSent();
    }

    public function test_imported_posts_are_available_to_existing_post_filters(): void
    {
        Http::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('qualified1', ['title' => 'Imported qualified post', 'score' => 5, 'num_comments' => 5]),
                    $this->postChild('pending1', ['title' => 'Imported pending post', 'score' => 4, 'num_comments' => 4]),
                ]),
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.reddit-posts.index', ['qualification_status' => 'qualified']))
            ->assertOk()
            ->assertSee('Imported qualified post')
            ->assertDontSee('Imported pending post');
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
