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

class FinalQualityAssuranceTest extends TestCase
{
    use BuildsRedditPostPayloads;
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_imported_post_stores_all_mapped_fields_under_the_selected_subreddit(): void
    {
        Http::fake();

        $admin = $this->adminUser();
        $saas = Subreddit::factory()->create(['name' => 'SaaS']);
        $startups = Subreddit::factory()->create(['name' => 'startups']);
        $createdUtc = 1700000000;

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $startups->getKey(),
                'json' => $this->listing([
                    $this->postChild('qa1', [
                        'title' => 'QA imported title',
                        'selftext' => 'QA imported body',
                        'author' => 'qa_author',
                        'score' => 12,
                        'num_comments' => 9,
                        'created_utc' => $createdUtc,
                        'permalink' => '/r/startups/comments/qa1/qa_imported_title/',
                        'url' => 'https://example.com/qa-imported-title',
                        'is_self' => false,
                        'upvote_ratio' => 0.88,
                    ]),
                ]),
            ])
            ->assertOk();

        $post = RedditPost::query()->where('reddit_id', 'qa1')->sole();

        $this->assertSame($startups->getKey(), $post->subreddit_id);
        $this->assertSame('QA imported title', $post->title);
        $this->assertSame('QA imported body', $post->selftext);
        $this->assertSame('qa_author', $post->author);
        $this->assertSame(12, $post->score);
        $this->assertSame(9, $post->num_comments);
        $this->assertSame('0.8800', $post->upvote_ratio);
        $this->assertSame('/r/startups/comments/qa1/qa_imported_title/', $post->permalink);
        $this->assertSame('https://example.com/qa-imported-title', $post->post_url);
        $this->assertSame(
            'https://www.reddit.com/r/startups/comments/qa1/qa_imported_title/.json',
            $post->comment_url
        );
        $this->assertFalse($post->is_self);
        $this->assertSame($createdUtc, $post->reddit_created_at->timestamp);
        $this->assertSame('qa1', $post->raw_data['id']);
        $this->assertNotNull($post->first_fetched_at);
        $this->assertNotNull($post->last_fetched_at);
        $this->assertSame(PostQualificationStatus::Qualified, $post->qualification_status);
        $this->assertSame(CommentCollectionStatus::Pending, $post->comments_collection_status);

        $this->assertDatabaseMissing('reddit_posts', ['subreddit_id' => $saas->getKey()]);
        $this->assertDatabaseCount('ai_analyses', 0);
        Http::assertNothingSent();
    }

    public function test_processing_states_are_tracked_separately_from_qualification(): void
    {
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $post = RedditPost::query()->create([
            'subreddit_id' => $subreddit->getKey(),
            'reddit_id' => 'processed1',
            'title' => 'Processed post',
            'selftext' => 'Processed body',
            'author' => 'author1',
            'score' => 10,
            'num_comments' => 8,
            'permalink' => '/r/SaaS/comments/processed1/post/',
            'post_url' => 'https://www.reddit.com/r/SaaS/comments/processed1/post/',
            'reddit_created_at' => now()->subDay(),
            'first_fetched_at' => now()->subDay(),
            'last_fetched_at' => now(),
            'qualification_status' => PostQualificationStatus::Qualified,
            'qualified_at' => now()->subDay(),
            'comments_collection_status' => CommentCollectionStatus::Completed,
            'comments_collected_at' => now()->subDay(),
        ]);

        $analysis = AiAnalysis::query()->create([
            'post_id' => $post->getKey(),
            'provider' => 'deepseek',
            'model' => 'deepseek-chat',
            'analysis_type' => 'business_opportunity',
            'analysis_status' => 'completed',
            'version' => 1,
            'analysis_result' => ['main_pain_point' => 'Cached QA report'],
            'analyzed_at' => now()->subDay(),
        ]);

        $this->assertSame(['pending', 'qualified'], array_map(
            static fn (PostQualificationStatus $status): string => $status->value,
            PostQualificationStatus::cases()
        ));
        $this->assertSame(PostQualificationStatus::Qualified, $post->fresh()->qualification_status);
        $this->assertSame(CommentCollectionStatus::Completed, $post->fresh()->comments_collection_status);
        $this->assertSame('completed', $analysis->fresh()->analysis_status);
        $this->assertSame(['main_pain_point' => 'Cached QA report'], $analysis->fresh()->analysis_result);
    }

    public function test_imported_posts_render_in_the_dashboard_post_list_and_details_page(): void
    {
        Http::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('details1', [
                        'title' => 'QA details title',
                        'selftext' => 'QA details body',
                        'author' => 'details_author',
                        'score' => 7,
                        'num_comments' => 6,
                    ]),
                ]),
            ])
            ->assertOk();

        $post = RedditPost::query()->where('reddit_id', 'details1')->sole();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Qualified Posts');

        $this->actingAs($admin)
            ->get(route('admin.reddit-posts.index', ['search' => 'QA details title']))
            ->assertOk()
            ->assertSee('QA details title');

        $this->actingAs($admin)
            ->get(route('admin.reddit-posts.show', $post))
            ->assertOk()
            ->assertSee('QA details title')
            ->assertSee('QA details body')
            ->assertSee('details_author')
            ->assertSee('Qualified')
            ->assertSee('Pending');

        Http::assertNothingSent();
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
