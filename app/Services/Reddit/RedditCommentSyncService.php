<?php

namespace App\Services\Reddit;

use App\Models\RedditComment;
use App\Models\RedditPost;
use Illuminate\Support\Facades\DB;

class RedditCommentSyncService
{
    /**
     * @var list<string>
     */
    private const UPDATE_COLUMNS = [
        'parent_id',
        'author',
        'body',
        'score',
        'link_id',
        'permalink',
        'depth',
        'reddit_created_at',
        'raw_data',
        'fetched_at',
    ];

    /**
     * @param  list<array<string, mixed>>  $comments
     * @return array{fetched: int, created: int, updated: int}
     */
    public function sync(RedditPost $post, array $comments): array
    {
        $fetched = count($comments);
        $rows = [];
        $fetchedAt = now()->format('Y-m-d H:i:s');

        foreach ($comments as $comment) {
            $commentId = trim((string) ($comment['reddit_comment_id'] ?? ''));

            if ($commentId === '') {
                continue;
            }

            $rows[$commentId] = [
                'post_id' => $post->getKey(),
                'reddit_comment_id' => $commentId,
                'parent_id' => $comment['parent_id'] ?? null,
                'author' => $comment['author'] ?? null,
                'body' => $comment['body'] ?? null,
                'score' => (int) ($comment['score'] ?? 0),
                'link_id' => $comment['link_id'] ?? null,
                'permalink' => $comment['permalink'] ?? null,
                'depth' => max(0, (int) ($comment['depth'] ?? 0)),
                'reddit_created_at' => ($comment['reddit_created_at'] ?? null)?->format('Y-m-d H:i:s'),
                'raw_data' => $this->encodeJson((array) ($comment['raw_data'] ?? [])),
                'fetched_at' => $fetchedAt,
            ];
        }

        if ($rows === []) {
            return [
                'fetched' => $fetched,
                'created' => 0,
                'updated' => 0,
            ];
        }

        $ids = array_keys($rows);
        $existing = RedditComment::query()
            ->whereIn('reddit_comment_id', $ids)
            ->pluck('reddit_comment_id')
            ->all();

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk(array_values($rows), 200) as $chunk) {
                RedditComment::query()->upsert($chunk, ['reddit_comment_id'], self::UPDATE_COLUMNS);
            }
        });

        return [
            'fetched' => $fetched,
            'created' => count($ids) - count($existing),
            'updated' => count($existing),
        ];
    }

    private function encodeJson(array $data): ?string
    {
        $encoded = json_encode(
            $data,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );

        return $encoded === false ? null : $encoded;
    }
}
