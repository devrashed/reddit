<?php

namespace Tests\Feature;

use App\Enums\PostQualificationStatus;
use App\Models\RedditPost;
use App\Models\Subreddit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsRedditPostPayloads;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class ManualImportEdgeCasesTest extends TestCase
{
    use BuildsRedditPostPayloads;
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_imports_empty_selftext_and_unicode_without_unsafe_rendering(): void
    {
        Http::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $unicode = $this->postChild('unicode1', [
            'title' => 'Café 🚀 日本語 — naïve',
            'selftext' => 'Emoji 😀 & special <b>bold</b> <script>alert("x")</script>',
            'author' => '作者',
            'score' => 5,
            'num_comments' => 5,
        ]);
        $empty = $this->postChild('empty1', [
            'title' => 'Post with empty selftext',
            'selftext' => '',
            'score' => 5,
            'num_comments' => 5,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([$unicode, $empty]),
            ])
            ->assertOk()
            ->assertJsonPath('summary.created', 2)
            ->assertJsonPath('summary.failed', 0);

        $unicodePost = RedditPost::query()->where('reddit_id', 'unicode1')->sole();
        $emptyPost = RedditPost::query()->where('reddit_id', 'empty1')->sole();

        $this->assertSame('Café 🚀 日本語 — naïve', $unicodePost->title);
        $this->assertSame('Emoji 😀 & special <b>bold</b> <script>alert("x")</script>', $unicodePost->selftext);
        $this->assertSame('作者', $unicodePost->author);
        $this->assertSame('', $emptyPost->selftext);
        $this->assertSame(PostQualificationStatus::Qualified, $unicodePost->qualification_status);
        $this->assertNotNull($unicodePost->comment_url);

        $this->actingAs($admin)
            ->get(route('admin.reddit-posts.index', ['search' => 'Café']))
            ->assertOk()
            ->assertSee('Café 🚀 日本語 — naïve');

        $this->actingAs($admin)
            ->get(route('admin.reddit-posts.show', $unicodePost))
            ->assertOk()
            ->assertSee('Emoji 😀 &amp; special', false)
            ->assertSee('&lt;b&gt;bold&lt;/b&gt;', false)
            ->assertDontSee('<b>bold</b>', false)
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert("x")</script>', false);

        Http::assertNothingSent();
        $this->assertDatabaseCount('ai_analyses', 0);
    }

    public function test_multiple_imports_for_the_same_subreddit_accumulate_without_duplicates(): void
    {
        Http::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $other = Subreddit::factory()->create(['name' => 'startups']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('first1'),
                    $this->postChild('first2'),
                ]),
            ])
            ->assertOk()
            ->assertJsonPath('summary.created', 2)
            ->assertJsonPath('summary.duplicates', 0);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('first2'),
                    $this->postChild('second1'),
                ]),
            ])
            ->assertOk()
            ->assertJsonPath('summary.created', 1)
            ->assertJsonPath('summary.duplicates', 1);

        $this->assertDatabaseCount('reddit_posts', 3);
        $this->assertSame(3, RedditPost::query()->where('subreddit_id', $subreddit->getKey())->count());
        $this->assertSame(0, RedditPost::query()->where('subreddit_id', $other->getKey())->count());
        $this->assertSame(1, RedditPost::query()->where('reddit_id', 'first2')->count());
    }

    public function test_imported_posts_below_thresholds_remain_pending(): void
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
                    $this->postChild('low-both', ['score' => 0, 'num_comments' => 0]),
                ]),
            ])
            ->assertOk()
            ->assertJsonPath('summary.qualified', 1);

        $this->assertSame(
            PostQualificationStatus::Qualified,
            RedditPost::query()->where('reddit_id', 'qualified1')->sole()->qualification_status
        );

        foreach (['low-comments', 'low-score', 'low-both'] as $redditId) {
            $this->assertSame(
                PostQualificationStatus::Pending,
                RedditPost::query()->where('reddit_id', $redditId)->sole()->qualification_status
            );
        }

        $this->actingAs($admin)
            ->get(route('admin.reddit-posts.index', ['qualification_status' => 'pending']))
            ->assertOk()
            ->assertSee('Post low-comments')
            ->assertDontSee('Post qualified1');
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
