<?php

namespace App\Services\Reddit;

use App\Enums\CommentCollectionStatus;
use App\Enums\PostQualificationStatus;
use App\Models\RedditPost;
use App\Models\Subreddit;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class RedditPostSyncService
{
    /**
     * Update-safe columns. Qualification and comment state are intentionally
     * excluded so a later listing refresh cannot reset local processing state.
     *
     * @var list<string>
     */
    private const UPDATE_COLUMNS = [
        'title',
        'selftext',
        'author',
        'post_url',
        'permalink',
        'comment_url',
        'score',
        'num_comments',
        'reddit_created_at',
        'last_fetched_at',
        'is_self',
        'upvote_ratio',
        'raw_data',
    ];

    public function __construct(private readonly RedditJsonParser $parser) {}

    /**
     * Upsert posts from a Reddit listing page.
     *
     * @param  list<array<string, mixed>>  $children
     * @return array{fetched: int, inserted: int, updated: int, skipped: int, oldest: CarbonImmutable|null}
     */
    public function sync(Subreddit $subreddit, array $children, ?CarbonInterface $cutoff = null): array
    {
        $parsed = $this->parser->parseChildren($children);

        return $this->syncParsed($subreddit, $parsed['posts'], $cutoff);
    }

    /**
     * Upsert normalized posts produced by the Reddit JSON parser.
     *
     * @param  list<array<string, mixed>>  $posts
     * @return array{fetched: int, inserted: int, updated: int, skipped: int, oldest: CarbonImmutable|null}
     */
    public function syncParsed(Subreddit $subreddit, array $posts, ?CarbonInterface $cutoff = null): array
    {
        $fetched = 0;
        $skipped = 0;
        $oldest = null;
        $rows = [];
        $fetchedAt = now()->format('Y-m-d H:i:s');

        foreach ($posts as $post) {
            $fetched++;
            $createdAt = $post['reddit_created_at'];

            if ($oldest === null || $createdAt->lt($oldest)) {
                $oldest = $createdAt;
            }

            if ($cutoff !== null && $createdAt->lt($cutoff)) {
                $skipped++;

                continue;
            }

            $rows[$post['reddit_id']] = $this->makeRow($subreddit, $post, $createdAt, $fetchedAt);
        }

        if ($rows === []) {
            return [
                'fetched' => $fetched,
                'inserted' => 0,
                'updated' => 0,
                'skipped' => $skipped,
                'oldest' => $oldest,
            ];
        }

        $ids = array_keys($rows);
        $existing = RedditPost::query()
            ->whereIn('reddit_id', $ids)
            ->pluck('reddit_id')
            ->all();

        DB::transaction(function () use ($rows): void {
            foreach (array_chunk(array_values($rows), 200) as $chunk) {
                RedditPost::query()->upsert($chunk, ['reddit_id'], self::UPDATE_COLUMNS);
            }
        });

        return [
            'fetched' => $fetched,
            'inserted' => count($ids) - count($existing),
            'updated' => count($existing),
            'skipped' => $skipped,
            'oldest' => $oldest,
        ];
    }

    /**
     * Insert only new posts from a manual import; existing post IDs are skipped.
     *
     * @param  list<array<string, mixed>>  $posts
     * @return array{fetched: int, inserted: int, duplicates: int, failed: int, skipped: int, oldest: CarbonImmutable|null}
     */
    public function importParsed(Subreddit $subreddit, array $posts): array
    {
        $fetched = count($posts);
        $oldest = null;
        $rows = [];
        $fetchedAt = now()->format('Y-m-d H:i:s');

        foreach ($posts as $post) {
            $createdAt = $post['reddit_created_at'];

            if ($oldest === null || $createdAt->lt($oldest)) {
                $oldest = $createdAt;
            }

            $rows[$post['reddit_id']] = $this->makeRow($subreddit, $post, $createdAt, $fetchedAt)
                + ['created_at' => $fetchedAt, 'updated_at' => $fetchedAt];
        }

        if ($rows === []) {
            return [
                'fetched' => $fetched,
                'inserted' => 0,
                'duplicates' => 0,
                'failed' => 0,
                'skipped' => 0,
                'oldest' => $oldest,
            ];
        }

        $ids = array_keys($rows);
        $existing = RedditPost::query()
            ->whereIn('reddit_id', $ids)
            ->pluck('reddit_id')
            ->all();

        $newRows = array_values(array_diff_key($rows, array_flip($existing)));
        $candidateCount = count($newRows);
        $inserted = 0;

        DB::transaction(function () use ($newRows, &$inserted): void {
            foreach (array_chunk($newRows, 200) as $chunk) {
                $inserted += RedditPost::query()->insertOrIgnore($chunk);
            }
        });

        $failed = max(0, $candidateCount - $inserted);

        return [
            'fetched' => $fetched,
            'inserted' => $inserted,
            'duplicates' => max(0, $fetched - $inserted - $failed),
            'failed' => $failed,
            'skipped' => 0,
            'oldest' => $oldest,
        ];
    }

    /**
     * @param  array<string, mixed>  $post
     * @return array<string, mixed>
     */
    private function makeRow(
        Subreddit $subreddit,
        array $post,
        CarbonInterface $createdAt,
        string $fetchedAt
    ): array {
        return [
            'subreddit_id' => $subreddit->getKey(),
            'reddit_id' => $post['reddit_id'],
            'title' => $post['title'],
            'selftext' => $post['selftext'],
            'author' => $post['author'],
            'post_url' => $post['post_url'],
            'permalink' => $post['permalink'],
            'comment_url' => $post['comment_url'],
            'score' => $post['score'],
            'num_comments' => $post['num_comments'],
            'reddit_created_at' => $createdAt->format('Y-m-d H:i:s'),
            'first_fetched_at' => $fetchedAt,
            'last_fetched_at' => $fetchedAt,
            'is_self' => $post['is_self'],
            'upvote_ratio' => $post['upvote_ratio'],
            'qualification_status' => PostQualificationStatus::Pending->value,
            'comments_collection_status' => CommentCollectionStatus::Pending->value,
            'raw_data' => $this->encodeJson($post['raw_data']),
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
