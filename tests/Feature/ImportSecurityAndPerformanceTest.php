<?php

namespace Tests\Feature;

use App\Models\Subreddit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsRedditPostPayloads;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class ImportSecurityAndPerformanceTest extends TestCase
{
    use BuildsRedditPostPayloads;
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_import_form_contains_a_csrf_token(): void
    {
        $admin = $this->adminUser();
        Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->get(route('admin.reddit-import.index'))
            ->assertOk()
            ->assertSee('name="_token"', false);
    }

    public function test_oversized_import_request_returns_a_meaningful_413_response(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $limit = (int) config('reddit.import_max_request_bytes', 16_000_000);

        $response = $this->withServerVariables(['CONTENT_LENGTH' => $limit + 1])
            ->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => '{}',
            ]);

        $response
            ->assertStatus(413)
            ->assertJsonStructure(['message']);

        $this->assertStringContainsString('too large', (string) $response->json('message'));
        $this->assertDatabaseCount('reddit_posts', 0);
        $this->assertDatabaseCount('collection_logs', 0);
    }

    public function test_configured_character_limit_rejects_large_json_before_import(): void
    {
        config()->set('reddit.import_max_characters', 20);

        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => str_repeat('x', 21),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('json');

        $this->assertDatabaseCount('reddit_posts', 0);
        $this->assertDatabaseCount('collection_logs', 0);
    }

    public function test_validation_failure_does_not_flash_the_json_payload_to_the_session(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $marker = 'UNIQUE_SECRET_IMPORT_PAYLOAD_MARKER';
        $json = json_encode([
            'kind' => 'Listing',
            'data' => ['children' => []],
            'marker' => $marker,
        ], JSON_THROW_ON_ERROR);

        $this->actingAs($admin)
            ->from(route('admin.reddit-import.index'))
            ->post(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => $json,
            ])
            ->assertRedirect(route('admin.reddit-import.index'))
            ->assertSessionHasErrors('json');

        $oldInput = session()->getOldInput();

        $this->assertArrayNotHasKey('json', $oldInput);
        $this->assertStringNotContainsString($marker, (string) json_encode($oldInput));
        $this->assertDatabaseCount('reddit_posts', 0);
    }

    public function test_large_imports_are_processed_in_batches(): void
    {
        $admin = $this->adminUser();
        $subreddit = Subreddit::factory()->create(['name' => 'SaaS']);
        $children = [];

        for ($index = 1; $index <= 250; $index++) {
            $children[] = $this->postChild('bulk'.$index, [
                'title' => 'Bulk post '.$index,
                'score' => 5,
                'num_comments' => 5,
            ]);
        }

        $this->actingAs($admin)
            ->postJson(route('admin.reddit-import.store'), [
                'subreddit_id' => $subreddit->getKey(),
                'json' => json_encode([
                    'kind' => 'Listing',
                    'data' => ['after' => null, 'children' => $children],
                ], JSON_THROW_ON_ERROR),
            ])
            ->assertOk()
            ->assertJsonPath('summary.received', 250)
            ->assertJsonPath('summary.imported', 250)
            ->assertJsonPath('summary.created', 250)
            ->assertJsonPath('summary.duplicates', 0)
            ->assertJsonPath('summary.failed', 0);

        $this->assertDatabaseCount('reddit_posts', 250);
    }
}
