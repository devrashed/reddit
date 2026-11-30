<?php

namespace Tests\Feature;

use App\Exceptions\CommentCollectionException;
use App\Services\Reddit\RedditCommentParser;
use Tests\TestCase;

class RedditCommentParserTest extends TestCase
{
    public function test_it_parses_two_listings_and_nested_replies_with_depth(): void
    {
        $result = app(RedditCommentParser::class)->parse($this->payload());

        $this->assertSame(3, $result['received']);
        $this->assertCount(3, $result['comments']);
        $this->assertSame(1, $result['ignored']);

        $comments = collect($result['comments'])->keyBy('reddit_comment_id');

        $this->assertSame('Totally new workflow', $comments['c1']['body']);
        $this->assertSame('t3_p1', $comments['c1']['parent_id']);
        $this->assertSame(0, $comments['c1']['depth']);
        $this->assertSame('Nested reply', $comments['c2']['body']);
        $this->assertSame('t1_c1', $comments['c2']['parent_id']);
        $this->assertSame(1, $comments['c2']['depth']);
        $this->assertSame('Deeper reply', $comments['c3']['body']);
        $this->assertSame('t1_c2', $comments['c3']['parent_id']);
        $this->assertSame(2, $comments['c3']['depth']);
        $this->assertSame('/r/SaaS/comments/p1/top/c1/', $comments['c1']['permalink']);
        $this->assertSame('t3_p1', $comments['c1']['link_id']);
        $this->assertSame(1700000000, $comments['c1']['reddit_created_at']->timestamp);

        $this->assertCount(2, $result['more']);
        $this->assertSame(['c4', 'c5'], $result['more'][0]['ids']);
        $this->assertSame(1, $result['more'][0]['depth']);
        $this->assertSame(['c6'], $result['more'][1]['ids']);
        $this->assertSame(0, $result['more'][1]['depth']);
    }

    public function test_it_accepts_a_single_comments_listing(): void
    {
        $result = app(RedditCommentParser::class)->parse([
            'kind' => 'Listing',
            'data' => [
                'children' => [
                    ['kind' => 't1', 'data' => $this->commentData('single1', 'Single comment', 't3_p1')],
                ],
            ],
        ]);

        $this->assertSame(1, $result['received']);
        $this->assertCount(1, $result['comments']);
        $this->assertSame('single1', $result['comments'][0]['reddit_comment_id']);
    }

    public function test_it_strips_a_comment_fullname_prefix_and_deduplicates_ids(): void
    {
        $data = $this->commentData('dup1', 'Duplicate', 't3_p1');
        $data['id'] = 't1_dup1';

        $result = app(RedditCommentParser::class)->parse([
            'data' => [
                'children' => [
                    ['kind' => 't1', 'data' => $data],
                    ['kind' => 't1', 'data' => $data],
                ],
            ],
        ]);

        $this->assertCount(1, $result['comments']);
        $this->assertSame('dup1', $result['comments'][0]['reddit_comment_id']);
        $this->assertSame(1, $result['duplicates']);
    }

    public function test_it_rejects_a_payload_without_a_comments_listing(): void
    {
        $this->expectException(CommentCollectionException::class);

        app(RedditCommentParser::class)->parse(['not' => 'a listing']);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function payload(): array
    {
        return [
            [
                'kind' => 'Listing',
                'data' => ['children' => [
                    ['kind' => 't3', 'data' => ['id' => 'p1']],
                ]],
            ],
            [
                'kind' => 'Listing',
                'data' => ['children' => [
                    [
                        'kind' => 't1',
                        'data' => array_merge($this->commentData('c1', 'Totally new workflow', 't3_p1'), [
                            'replies' => [
                                'kind' => 'Listing',
                                'data' => ['children' => [
                                    [
                                        'kind' => 't1',
                                        'data' => array_merge($this->commentData('c2', 'Nested reply', 't1_c1'), [
                                            'replies' => [
                                                'kind' => 'Listing',
                                                'data' => ['children' => [
                                                    [
                                                        'kind' => 't1',
                                                        'data' => array_merge($this->commentData('c3', 'Deeper reply', 't1_c2'), [
                                                            'created_utc' => 1700000200,
                                                        ]),
                                                    ],
                                                ]],
                                            ],
                                        ]),
                                    ],
                                    [
                                        'kind' => 'more',
                                        'data' => [
                                            'children' => ['c4', 'c5'],
                                            'parent_id' => 't1_c1',
                                            'count' => 2,
                                        ],
                                    ],
                                ]],
                            ],
                        ]),
                    ],
                    [
                        'kind' => 'more',
                        'data' => [
                            'children' => ['c6'],
                            'parent_id' => 't3_p1',
                            'count' => 1,
                        ],
                    ],
                    ['kind' => 't3', 'data' => ['id' => 'duplicate-post-entry']],
                ]],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function commentData(string $id, string $body, string $parentId): array
    {
        return [
            'id' => $id,
            'parent_id' => $parentId,
            'author' => 'author_'.$id,
            'body' => $body,
            'score' => 10,
            'link_id' => 't3_p1',
            'permalink' => '/r/SaaS/comments/p1/top/'.$id.'/',
            'created_utc' => 1700000000,
        ];
    }
}
