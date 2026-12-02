<?php

namespace App\Services\Reddit;

use App\Contracts\RedditCommentProvider;
use App\Exceptions\CommentCollectionException;
use App\Models\RedditPost;

class LocalFixtureCommentProvider implements RedditCommentProvider
{
    public function name(): string
    {
        return 'local_fixture';
    }

    public function isConfigured(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    /**
     * Return deterministic local-only comments for workflow testing.
     *
     * @return array<mixed>
     */
    public function fetch(RedditPost $post): array
    {
        if (! $this->isConfigured()) {
            throw new CommentCollectionException(
                'The local fixture comment provider is only available in local or testing environments.'
            );
        }

        $now = now()->timestamp;
        $postId = (string) $post->reddit_id;
        $fixtureKey = 'fx'.substr(sha1($postId), 0, 12);
        $commentId = $fixtureKey.'1';
        $replyId = $fixtureKey.'2';
        $basePermalink = $post->permalink
            ? rtrim((string) $post->permalink, '/')
            : '/r/fixture/comments/'.$postId;

        return [
            [
                'kind' => 'Listing',
                'data' => ['children' => [
                    ['kind' => 't3', 'data' => ['id' => $postId]],
                ]],
            ],
            [
                'kind' => 'Listing',
                'data' => ['children' => [
                    [
                        'kind' => 't1',
                        'data' => [
                            'id' => $commentId,
                            'parent_id' => 't3_'.$postId,
                            'author' => 'local_fixture',
                            'body' => 'Local fixture comment for queue and status workflow testing. No Reddit request was made.',
                            'score' => 7,
                            'link_id' => 't3_'.$postId,
                            'permalink' => $basePermalink.'/'.$commentId.'/',
                            'created_utc' => $now,
                            'replies' => [
                                'kind' => 'Listing',
                                'data' => ['children' => [
                                    [
                                        'kind' => 't1',
                                        'data' => [
                                            'id' => $replyId,
                                            'parent_id' => 't1_'.$commentId,
                                            'author' => 'local_fixture',
                                            'body' => 'Local fixture nested reply for parser depth testing. No Reddit request was made.',
                                            'score' => 2,
                                            'link_id' => 't3_'.$postId,
                                            'permalink' => $basePermalink.'/'.$replyId.'/',
                                            'created_utc' => $now,
                                        ],
                                    ],
                                ]],
                            ],
                        ],
                    ],
                ]],
            ],
        ];
    }
}
