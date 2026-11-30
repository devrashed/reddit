<?php

namespace Tests\Feature;

use App\Enums\PostQualificationStatus;
use App\Models\CollectionLog;
use App\Models\RedditPost;
use App\Models\Subreddit;
use App\Models\User;
use App\Services\Reddit\PostQualificationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsRedditPostPayloads;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class RedditJsonImportTest extends TestCase
{
    use BuildsRedditPostPayloads;
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_guests_and_non_admins_cannot_access_the_import_page(): void
    {
        $this->get(route('admin.reddit-import.index'))->assertRedirect('/login');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.reddit-import.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => 1,
                'json' => '{}',
            ])
            ->assertForbidden();
    }

    public function test_administrators_can_view_the_import_page(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create([
            'name' => 'SaaS',
            'display_name' => 'SaaS Founders',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reddit-import.index'))
            ->assertOk()
            ->assertSee('Import Reddit JSON')
            ->assertSee('Manual import')
            ->assertSee('r/SaaS')
            ->assertSee('SaaS Founders')
            ->assertSee('Import JSON')
            ->assertSee('Clear')
            ->assertSee('name="json"', false)
            ->assertSee('data-reddit-import-form', false)
            ->assertDontSee('Reddit JSON URL');
    }

    public function test_the_import_page_explains_when_no_subreddits_exist(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->get(route('admin.reddit-import.index'))
            ->assertOk()
            ->assertSee('No subreddits are available.')
            ->assertSee('Add a subreddit');
    }

    public function test_a_valid_listing_imports_posts_qualifies_them_and_records_a_log(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $payload = $this->listing([
            $this->postChild('p1', ['score' => 5, 'num_comments' => 5]),
            $this->postChild('p2', ['score' => 5, 'num_comments' => 4]),
            $this->postChild('p3', ['score' => 4, 'num_comments' => 5]),
        ]);

        $response = $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $payload,
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('summary.subreddit_id', $subreddit->getKey())
            ->assertJsonPath('summary.subreddit_name', 'SaaS')
            ->assertJsonPath('summary.received', 3)
            ->assertJsonPath('summary.imported', 3)
            ->assertJsonPath('summary.created', 3)
            ->assertJsonPath('summary.duplicates', 0)
            ->assertJsonPath('summary.failed', 0)
            ->assertJsonPath('summary.qualified', 1)
            ->assertJsonPath('summary.ignored', 0)
            ->assertJsonStructure(['message', 'summary', 'summary_html']);

        $this->assertStringContainsString('Import complete', (string) $response->json('summary_html'));
        $this->assertStringContainsString('r/SaaS', (string) $response->json('summary_html'));

        $this->assertDatabaseCount('reddit_posts', 3);
        $this->assertSame(
            PostQualificationStatus::Qualified,
            RedditPost::query()->where('reddit_id', 'p1')->sole()->qualification_status
        );
        $this->assertSame(
            PostQualificationStatus::Pending,
            RedditPost::query()->where('reddit_id', 'p2')->sole()->qualification_status
        );
        $this->assertSame(
            PostQualificationStatus::Pending,
            RedditPost::query()->where('reddit_id', 'p3')->sole()->qualification_status
        );

        $log = CollectionLog::query()->where('collection_type', CollectionLog::TYPE_IMPORT)->sole();

        $this->assertSame(CollectionLog::STATUS_COMPLETED, $log->status);
        $this->assertSame(3, $log->posts_fetched);
        $this->assertSame(3, $log->posts_created);
        $this->assertSame(0, $log->posts_updated);
        $this->assertSame(1, $log->newly_qualified_posts);
        $this->assertSame(1, $log->qualified_posts);
        $this->assertNotNull($log->started_at);
        $this->assertNotNull($log->finished_at);
    }

    public function test_import_uses_dynamic_qualification_thresholds(): void
    {
        Http::fake();

        app(PostQualificationSettings::class)->save([
            'qualification_min_upvotes' => 10,
            'qualification_min_comments' => 15,
        ]);

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('dynamic-qualified', ['score' => 10, 'num_comments' => 15]),
                    $this->postChild('dynamic-low-score', ['score' => 9, 'num_comments' => 30]),
                    $this->postChild('dynamic-low-comments', ['score' => 30, 'num_comments' => 14]),
                ]),
            ])
            ->assertOk()
            ->assertJsonPath('summary.qualified', 1);

        $this->assertSame(
            PostQualificationStatus::Qualified,
            RedditPost::query()->where('reddit_id', 'dynamic-qualified')->sole()->qualification_status
        );
        $this->assertSame(
            PostQualificationStatus::Pending,
            RedditPost::query()->where('reddit_id', 'dynamic-low-score')->sole()->qualification_status
        );
        $this->assertSame(
            PostQualificationStatus::Pending,
            RedditPost::query()->where('reddit_id', 'dynamic-low-comments')->sole()->qualification_status
        );

        Http::assertNothingSent();
    }

    public function test_reimporting_skips_duplicate_posts_and_continues_with_new_posts(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('p1', ['title' => 'Original title', 'score' => 4, 'num_comments' => 4]),
                ]),
            ])
            ->assertOk()
            ->assertJsonPath('summary.created', 1);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('p1', ['title' => 'Updated title', 'score' => 9, 'num_comments' => 9]),
                    $this->postChild('p2', ['title' => 'New title', 'score' => 5, 'num_comments' => 5]),
                ]),
            ])
            ->assertOk()
            ->assertJsonPath('summary.received', 2)
            ->assertJsonPath('summary.imported', 1)
            ->assertJsonPath('summary.created', 1)
            ->assertJsonPath('summary.duplicates', 1)
            ->assertJsonPath('summary.failed', 0)
            ->assertJsonPath('summary.qualified', 1);

        $duplicate = RedditPost::query()->where('reddit_id', 'p1')->sole();
        $newPost = RedditPost::query()->where('reddit_id', 'p2')->sole();

        $this->assertDatabaseCount('reddit_posts', 2);
        $this->assertSame('Original title', $duplicate->title);
        $this->assertSame(4, $duplicate->score);
        $this->assertSame(PostQualificationStatus::Pending, $duplicate->qualification_status);
        $this->assertSame(PostQualificationStatus::Qualified, $newPost->qualification_status);
        $this->assertDatabaseCount('collection_logs', 2);

        $latestLog = CollectionLog::query()
            ->where('collection_type', CollectionLog::TYPE_IMPORT)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(2, $latestLog->posts_fetched);
        $this->assertSame(1, $latestLog->posts_created);
        $this->assertSame(0, $latestLog->posts_updated);
        $this->assertStringContainsString('1 duplicate post(s) were skipped', (string) $latestLog->notes);
    }

    public function test_duplicate_ids_inside_one_payload_are_inserted_once(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('p1', ['title' => 'First copy', 'score' => 4, 'num_comments' => 4]),
                    $this->postChild('p1', ['title' => 'Second copy', 'score' => 9, 'num_comments' => 9]),
                ]),
            ])
            ->assertOk()
            ->assertJsonPath('summary.received', 2)
            ->assertJsonPath('summary.imported', 1)
            ->assertJsonPath('summary.created', 1)
            ->assertJsonPath('summary.duplicates', 1)
            ->assertJsonPath('summary.failed', 0);

        $this->assertDatabaseCount('reddit_posts', 1);
        $this->assertDatabaseHas('reddit_posts', [
            'reddit_id' => 'p1',
            'title' => 'Second copy',
        ]);
    }

    public function test_an_import_of_only_duplicates_completes_without_inserting_rows(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $payload = $this->listing([
            $this->postChild('p1', ['title' => 'Original title', 'score' => 4, 'num_comments' => 4]),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $payload,
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $payload,
            ])
            ->assertOk()
            ->assertJsonPath('summary.received', 1)
            ->assertJsonPath('summary.imported', 0)
            ->assertJsonPath('summary.created', 0)
            ->assertJsonPath('summary.duplicates', 1)
            ->assertJsonPath('summary.failed', 0)
            ->assertJsonPath('summary.qualified', 0);

        $this->assertDatabaseCount('reddit_posts', 1);
        $this->assertDatabaseHas('reddit_posts', [
            'reddit_id' => 'p1',
            'title' => 'Original title',
            'score' => 4,
        ]);

        $latestLog = CollectionLog::query()
            ->where('collection_type', CollectionLog::TYPE_IMPORT)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(CollectionLog::STATUS_COMPLETED, $latestLog->status);
        $this->assertSame(1, $latestLog->posts_fetched);
        $this->assertSame(0, $latestLog->posts_created);
        $this->assertStringContainsString('1 duplicate post(s) were skipped', (string) $latestLog->notes);
    }

    public function test_empty_json_is_rejected_without_creating_a_log(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => '   ',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('json');

        $this->assertDatabaseCount('reddit_posts', 0);
        $this->assertDatabaseCount('collection_logs', 0);
    }

    public function test_a_missing_subreddit_is_rejected_before_import(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => 999999,
                'json' => $this->listing([$this->postChild('p1')]),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('subreddit_id');

        $this->assertDatabaseCount('reddit_posts', 0);
        $this->assertDatabaseCount('collection_logs', 0);
    }

    public function test_invalid_json_returns_a_validation_error_without_creating_a_log(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => 'this is not json',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('json');

        $this->assertDatabaseCount('reddit_posts', 0);
        $this->assertDatabaseCount('collection_logs', 0);
    }

    public function test_a_listing_without_posts_is_rejected(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => json_encode([
                    'kind' => 'Listing',
                    'data' => ['children' => []],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('json');

        $this->assertDatabaseCount('reddit_posts', 0);
        $this->assertDatabaseCount('collection_logs', 0);
    }

    public function test_a_payload_without_a_listing_structure_is_rejected(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => json_encode(['kind' => 'Thing'], JSON_THROW_ON_ERROR),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('json');

        $this->assertDatabaseCount('reddit_posts', 0);
    }

    public function test_posts_are_ignored_when_they_are_not_t3_entries(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $response = $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('p1'),
                    ['kind' => 'more', 'data' => ['id' => 'more1']],
                    ['kind' => 't3', 'data' => ['id' => 'missing-title', 'created_utc' => 1700000000]],
                ]),
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('summary.received', 3)
            ->assertJsonPath('summary.imported', 1)
            ->assertJsonPath('summary.duplicates', 0)
            ->assertJsonPath('summary.failed', 0)
            ->assertJsonPath('summary.ignored', 2);

        $this->assertDatabaseCount('reddit_posts', 1);
    }

    public function test_admin_changed_thresholds_are_used_by_new_imports(): void
    {
        Http::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->settingsPayload([
                'qualification_min_upvotes' => 10,
                'qualification_min_comments' => 20,
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('both', ['score' => 10, 'num_comments' => 20]),
                    $this->postChild('upvotes-only', ['score' => 10, 'num_comments' => 19]),
                    $this->postChild('comments-only', ['score' => 9, 'num_comments' => 20]),
                    $this->postChild('neither', ['score' => 9, 'num_comments' => 19]),
                ]),
            ])
            ->assertOk()
            ->assertJsonPath('summary.qualified', 1);

        $this->assertSame(
            PostQualificationStatus::Qualified,
            RedditPost::query()->where('reddit_id', 'both')->sole()->qualification_status
        );

        foreach (['upvotes-only', 'comments-only', 'neither'] as $redditId) {
            $this->assertSame(
                PostQualificationStatus::Pending,
                RedditPost::query()->where('reddit_id', $redditId)->sole()->qualification_status
            );
        }

        Http::assertNothingSent();
    }

    public function test_admin_changed_thresholds_are_used_by_pending_rechecking(): void
    {
        Http::fake();

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->settingsPayload([
                'qualification_min_upvotes' => 20,
                'qualification_min_comments' => 20,
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $this->listing([
                    $this->postChild('recheck1', ['score' => 15, 'num_comments' => 15]),
                ]),
            ])
            ->assertOk();

        $post = RedditPost::query()->where('reddit_id', 'recheck1')->sole();
        $this->assertSame(PostQualificationStatus::Pending, $post->qualification_status);

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), $this->settingsPayload([
                'qualification_min_upvotes' => 10,
                'qualification_min_comments' => 10,
            ]))
            ->assertSessionHasNoErrors();

        $this->artisan('reddit:recheck-pending-posts')
            ->expectsOutputToContain('Rechecked 1 pending post(s)')
            ->assertSuccessful();

        $post->refresh();

        $this->assertSame(PostQualificationStatus::Qualified, $post->qualification_status);
        $this->assertNotNull($post->pending_rechecked_at);
        $this->assertDatabaseCount('ai_analyses', 0);
        Http::assertNothingSent();
    }

    public function test_import_summary_displays_required_counts_and_failed_records(): void
    {
        $html = view('admin.reddit-import._summary', [
            'summary' => $this->summary([
                'received' => 120,
                'imported' => 95,
                'created' => 95,
                'duplicates' => 20,
                'qualified' => 12,
                'ignored' => 5,
                'failed' => 2,
            ]),
        ])->render();

        $this->assertStringContainsString('Total posts found', $html);
        $this->assertStringContainsString('New posts imported', $html);
        $this->assertStringContainsString('Duplicate posts skipped', $html);
        $this->assertStringContainsString('Invalid posts skipped', $html);
        $this->assertStringContainsString('Failed records', $html);
        $this->assertStringContainsString('Import completed with issues', $html);
        $this->assertStringContainsString('120', $html);
        $this->assertStringContainsString('95', $html);
        $this->assertStringContainsString('20', $html);
        $this->assertStringContainsString('5', $html);
        $this->assertStringContainsString('2', $html);
        $this->assertStringContainsString('Qualification: 12 newly qualified post(s).', $html);
    }

    public function test_import_summary_hides_failed_records_when_none_failed(): void
    {
        $html = view('admin.reddit-import._summary', [
            'summary' => $this->summary([
                'received' => 10,
                'imported' => 7,
                'created' => 7,
                'duplicates' => 2,
                'qualified' => 3,
                'ignored' => 1,
                'failed' => 0,
            ]),
        ])->render();

        $this->assertStringContainsString('Total posts found', $html);
        $this->assertStringContainsString('New posts imported', $html);
        $this->assertStringContainsString('Duplicate posts skipped', $html);
        $this->assertStringContainsString('Invalid posts skipped', $html);
        $this->assertStringNotContainsString('Failed records', $html);
        $this->assertStringContainsString('Import complete', $html);
    }

    /**
     * @param  array<string, int>  $overrides
     * @return array<string, int|string>
     */
    private function summary(array $overrides = []): array
    {
        return array_merge([
            'subreddit_id' => 1,
            'subreddit_name' => 'SaaS',
            'received' => 10,
            'imported' => 7,
            'created' => 7,
            'duplicates' => 2,
            'qualified' => 3,
            'ignored' => 1,
            'failed' => 0,
            'log_id' => 1,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function settingsPayload(array $overrides = []): array
    {
        return array_merge([
            'provider' => 'openai_compatible',
            'api_type' => 'chat_completions',
            'base_url' => 'https://api.deepseek.com',
            'api_key' => '',
            'model_ids' => 'deepseek-chat',
            'deepseek_timeout' => 60,
            'ai_comments_limit' => 40,
            'ai_content_limit' => 24000,
            'qualification_min_upvotes' => 5,
            'qualification_min_comments' => 5,
            'comments_auto_enabled' => 1,
            'comments_check_interval_minutes' => 10,
            'comments_wait_minutes' => 60,
        ], $overrides);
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
