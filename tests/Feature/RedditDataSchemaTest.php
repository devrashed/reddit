<?php

namespace Tests\Feature;

use App\Enums\PostQualificationStatus;
use App\Models\AiAnalysis;
use App\Models\RedditPost;
use App\Models\Subreddit;
use App\Services\Reddit\RedditPostSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\BuildsRedditPostPayloads;
use Tests\TestCase;

class RedditDataSchemaTest extends TestCase
{
    use BuildsRedditPostPayloads;
    use RefreshDatabase;

    public function test_posts_use_canonical_columns_and_indexes(): void
    {
        $this->assertTrue(Schema::hasColumns('reddit_posts', [
            'id',
            'subreddit_id',
            'reddit_id',
            'title',
            'selftext',
            'author',
            'post_url',
            'permalink',
            'score',
            'num_comments',
            'reddit_created_at',
            'first_fetched_at',
            'last_fetched_at',
            'is_self',
            'upvote_ratio',
            'qualification_status',
            'qualified_at',
            'pending_rechecked_at',
            'raw_data',
            'created_at',
            'updated_at',
        ]));

        $postIndexes = collect(Schema::getIndexes('reddit_posts'))->pluck('name');

        $this->assertContains('reddit_posts_reddit_id_unique', $postIndexes);
        $this->assertContains('reddit_posts_num_comments_index', $postIndexes);
    }

    public function test_post_sync_stores_canonical_fields(): void
    {
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $result = app(RedditPostSyncService::class)->sync($subreddit, [
            $this->postChild('p1', [
                'title' => 'Canonical title',
                'selftext' => 'Canonical body',
                'author' => 'author1',
                'score' => 12,
                'num_comments' => 8,
                'upvote_ratio' => 0.91,
            ]),
        ]);

        $post = RedditPost::query()->where('reddit_id', 'p1')->sole();

        $this->assertSame(1, $result['fetched']);
        $this->assertSame(1, $result['inserted']);
        $this->assertSame('Canonical title', $post->title);
        $this->assertSame('Canonical body', $post->selftext);
        $this->assertSame(12, $post->score);
        $this->assertSame(8, $post->num_comments);
        $this->assertSame('0.9100', $post->upvote_ratio);
        $this->assertSame(PostQualificationStatus::Pending, $post->qualification_status);
    }

    public function test_post_relationships_and_cascade_delete_ai_analyses(): void
    {
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $post = RedditPost::query()->create([
            'subreddit_id' => $subreddit->getKey(),
            'reddit_id' => 'relation1',
            'title' => 'Relationship post',
            'score' => 10,
            'num_comments' => 5,
            'reddit_created_at' => now()->subDay(),
            'first_fetched_at' => now()->subDay(),
            'last_fetched_at' => now(),
        ]);

        $analysis = AiAnalysis::query()->create([
            'post_id' => $post->getKey(),
            'provider' => 'deepseek',
            'model' => 'deepseek-chat',
            'analysis_type' => 'business_opportunity',
            'analysis_status' => 'completed',
            'version' => 1,
            'analysis_result' => ['main_pain_point' => 'Cached report'],
            'analyzed_at' => now(),
        ]);

        $this->assertTrue($post->subreddit->is($subreddit));
        $this->assertTrue($subreddit->posts()->whereKey($post->getKey())->exists());
        $this->assertTrue($post->aiAnalyses()->whereKey($analysis->getKey())->exists());

        $subreddit->delete();

        $this->assertDatabaseMissing('reddit_posts', ['id' => $post->getKey()]);
        $this->assertDatabaseMissing('ai_analyses', ['id' => $analysis->getKey()]);
    }
}
