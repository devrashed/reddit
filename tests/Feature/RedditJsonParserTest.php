<?php

namespace Tests\Feature;

use App\Services\Reddit\RedditJsonParser;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RedditJsonParserTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_maps_reddit_fields_to_the_existing_posts_schema(): void
    {
        $createdUtc = 1700000000;
        $data = [
            'id' => 'abc123',
            'title' => 'Need a better invoicing workflow',
            'selftext' => 'The current tools are too slow.',
            'author' => 'founder_one',
            'score' => 42,
            'num_comments' => 17,
            'created_utc' => $createdUtc,
            'permalink' => '/r/SaaS/comments/abc123/need_a_better_invoicing_workflow/',
            'url' => 'https://www.reddit.com/r/SaaS/comments/abc123/need_a_better_invoicing_workflow/',
            'is_self' => true,
            'upvote_ratio' => 0.91,
        ];

        $result = app(RedditJsonParser::class)->parse($this->listing([
            ['kind' => 't3', 'data' => $data],
        ]));

        $this->assertSame(1, $result['received']);
        $this->assertSame(0, $result['ignored']);
        $this->assertCount(1, $result['posts']);

        $post = $result['posts'][0];

        $this->assertSame([
            'reddit_id',
            'title',
            'selftext',
            'author',
            'score',
            'num_comments',
            'upvote_ratio',
            'permalink',
            'post_url',
            'comment_url',
            'is_self',
            'reddit_created_at',
            'raw_data',
        ], array_keys($post));

        $this->assertSame('abc123', $post['reddit_id']);
        $this->assertSame('Need a better invoicing workflow', $post['title']);
        $this->assertSame('The current tools are too slow.', $post['selftext']);
        $this->assertSame('founder_one', $post['author']);
        $this->assertSame(42, $post['score']);
        $this->assertSame(17, $post['num_comments']);
        $this->assertSame(0.91, $post['upvote_ratio']);
        $this->assertSame('/r/SaaS/comments/abc123/need_a_better_invoicing_workflow/', $post['permalink']);
        $this->assertSame($data['url'], $post['post_url']);
        $this->assertSame(
            'https://www.reddit.com/r/SaaS/comments/abc123/need_a_better_invoicing_workflow/.json',
            $post['comment_url']
        );
        $this->assertTrue($post['is_self']);
        $this->assertInstanceOf(CarbonImmutable::class, $post['reddit_created_at']);
        $this->assertSame($createdUtc, $post['reddit_created_at']->timestamp);
        $this->assertSame($data, $post['raw_data']);

        foreach (array_keys($post) as $column) {
            $this->assertTrue(Schema::hasColumn('reddit_posts', $column), "Missing column: {$column}");
        }

        foreach (['reddit_post_id', 'description', 'upvotes', 'comment_count', 'reddit_url'] as $duplicate) {
            $this->assertArrayNotHasKey($duplicate, $post);
            $this->assertFalse(Schema::hasColumn('reddit_posts', $duplicate));
        }
    }

    public function test_it_ignores_non_post_and_invalid_children(): void
    {
        $result = app(RedditJsonParser::class)->parse($this->listing([
            ['kind' => 't3', 'data' => $this->validData('valid1')],
            ['kind' => 'more', 'data' => ['id' => 'more1']],
            ['kind' => 't3', 'data' => ['id' => 'missing-title', 'created_utc' => 1700000000]],
            'not-an-array',
        ]));

        $this->assertSame(4, $result['received']);
        $this->assertSame(3, $result['ignored']);
        $this->assertCount(1, $result['posts']);
        $this->assertSame('valid1', $result['posts'][0]['reddit_id']);
    }

    public function test_it_accepts_post_data_when_the_child_kind_is_omitted(): void
    {
        $result = app(RedditJsonParser::class)->parse($this->listing([
            ['data' => $this->validData('nokind1')],
        ]));

        $this->assertSame(1, $result['received']);
        $this->assertSame(0, $result['ignored']);
        $this->assertSame('nokind1', $result['posts'][0]['reddit_id']);
    }

    public function test_it_skips_posts_with_values_outside_schema_limits(): void
    {
        $valid = $this->validData('valid1');
        $longTitle = $this->validData('long1');
        $longTitle['title'] = str_repeat('x', 301);

        $result = app(RedditJsonParser::class)->parse($this->listing([
            ['kind' => 't3', 'data' => $valid],
            ['kind' => 't3', 'data' => $longTitle],
        ]));

        $this->assertSame(2, $result['received']);
        $this->assertSame(1, $result['ignored']);
        $this->assertCount(1, $result['posts']);
        $this->assertSame('valid1', $result['posts'][0]['reddit_id']);
    }

    public function test_it_clamps_negative_comment_counts(): void
    {
        $data = $this->validData('negative1');
        $data['num_comments'] = -5;

        $result = app(RedditJsonParser::class)->parse($this->listing([
            ['kind' => 't3', 'data' => $data],
        ]));

        $this->assertSame(0, $result['posts'][0]['num_comments']);
    }

    public function test_it_normalizes_missing_optional_fields(): void
    {
        $result = app(RedditJsonParser::class)->parse($this->listing([
            ['kind' => 't3', 'data' => [
                'id' => 'minimal1',
                'title' => 'Minimal post',
                'created_utc' => 1700000000,
            ]],
        ]));

        $post = $result['posts'][0];

        $this->assertNull($post['selftext']);
        $this->assertNull($post['author']);
        $this->assertSame(0, $post['score']);
        $this->assertSame(0, $post['num_comments']);
        $this->assertNull($post['upvote_ratio']);
        $this->assertNull($post['permalink']);
        $this->assertNull($post['post_url']);
        $this->assertNull($post['comment_url']);
        $this->assertFalse($post['is_self']);
        $this->assertInstanceOf(CarbonImmutable::class, $post['reddit_created_at']);
    }

    public function test_empty_children_return_an_empty_result(): void
    {
        $result = app(RedditJsonParser::class)->parse($this->listing([]));

        $this->assertSame(0, $result['received']);
        $this->assertSame(0, $result['ignored']);
        $this->assertSame([], $result['posts']);
    }

    public function test_invalid_json_throws_a_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        app(RedditJsonParser::class)->parse('this is not json');
    }

    public function test_payload_without_data_children_throws_a_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        app(RedditJsonParser::class)->parse(json_encode([
            'kind' => 'Listing',
            'data' => ['after' => null],
        ], JSON_THROW_ON_ERROR));
    }

    public function test_top_level_children_array_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(RedditJsonParser::class)->parse(json_encode([
            ['kind' => 't3', 'data' => $this->validData('nested1')],
        ], JSON_THROW_ON_ERROR));
    }

    /**
     * @param  list<mixed>  $children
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

    /**
     * @return array<string, mixed>
     */
    private function validData(string $id): array
    {
        return [
            'id' => $id,
            'title' => 'Post '.$id,
            'selftext' => 'Body '.$id,
            'author' => 'author_'.$id,
            'score' => 5,
            'num_comments' => 5,
            'created_utc' => 1700000000,
            'permalink' => "/r/SaaS/comments/{$id}/post_{$id}/",
            'url' => "https://www.reddit.com/r/SaaS/comments/{$id}/post_{$id}/",
            'is_self' => true,
            'upvote_ratio' => 0.92,
        ];
    }
}
