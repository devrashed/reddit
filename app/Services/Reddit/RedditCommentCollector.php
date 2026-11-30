<?php

namespace App\Services\Reddit;

use App\Contracts\RedditCommentProvider;
use App\Enums\CommentCollectionStatus;
use App\Enums\PostQualificationStatus;
use App\Exceptions\CommentCollectionException;
use App\Models\CollectionLog;
use App\Models\RedditPost;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class RedditCommentCollector
{
    public function __construct(
        private readonly RedditCommentProvider $provider,
        private readonly RedditCommentParser $parser,
        private readonly RedditCommentSyncService $comments,
        private readonly CollectionLogService $logs,
        private readonly CommentCollectionSettings $settings
    ) {}

    public function isConfigured(): bool
    {
        return $this->provider->isConfigured();
    }

    /**
     * @return Builder<RedditPost>
     */
    public function eligibleQuery(): Builder
    {
        $scope = (string) config('comments.scope', 'all');
        $maxAttempts = max(1, (int) config('comments.max_attempts', 3));
        $waitMinutes = $this->settings->waitMinutes();
        $cutoff = now()->subMinutes($waitMinutes);

        return RedditPost::query()
            ->whereNotNull('comment_url')
            ->where('comment_url', '!=', '')
            ->whereIn('comments_collection_status', [
                CommentCollectionStatus::Pending->value,
                CommentCollectionStatus::Failed->value,
                CommentCollectionStatus::Partial->value,
            ])
            ->where('comment_collection_attempts', '<', $maxAttempts)
            ->when(
                $scope === 'qualified',
                fn (Builder $query): Builder => $query->where(
                    'qualification_status',
                    PostQualificationStatus::Qualified->value
                )
            )
            ->when(
                $scope === 'qualified',
                fn (Builder $query): Builder => $query
                    ->whereNotNull('qualified_at')
                    ->where('qualified_at', '<=', $cutoff),
                fn (Builder $query): Builder => $query->whereRaw(
                    'COALESCE(first_fetched_at, created_at) <= ?',
                    [$cutoff]
                )
            )
            ->orderBy('id');
    }

    /**
     * Collect comments for one post.
     *
     * @return array{post_id: int, status: string, fetched: int, created: int, updated: int, more: int, duplicates: int, ignored: int}
     */
    public function collect(RedditPost $post): array
    {
        if (! $this->provider->isConfigured()) {
            throw new CommentCollectionException(
                'Reddit comments provider is not configured. Add approved Reddit API credentials first.'
            );
        }

        $lock = Cache::lock(
            'reddit-comments:'.$post->getKey(),
            max(30, (int) config('comments.lock_seconds', 600))
        );

        if (! $lock->get()) {
            throw new CommentCollectionException('Comment collection is already running for this post.', true);
        }

        $log = null;

        try {
            $post->refresh();
            $post->loadMissing('subreddit:id,name');

            if ($post->subreddit === null) {
                throw new CommentCollectionException('The post cannot be collected because its subreddit is missing.');
            }

            if (blank($post->comment_url)) {
                throw new CommentCollectionException(
                    'The post cannot be collected because it does not have a comment_url.'
                );
            }

            $log = $this->logs->start($post->subreddit, CollectionLog::TYPE_COMMENTS);

            $post->forceFill([
                'comments_collection_status' => CommentCollectionStatus::Processing->value,
                'comments_collection_started_at' => now(),
                'comments_collection_error' => null,
            ])->save();
            $post->increment('comment_collection_attempts');

            $payload = $this->provider->fetch($post);
            $parsed = $this->parser->parse($payload);

            $hasMore = $parsed['more'] !== [];
            $status = $hasMore
                ? CommentCollectionStatus::Partial
                : CommentCollectionStatus::Completed;
            $partialReason = $hasMore
                ? count($parsed['more']).' more-comment placeholder(s) were not expanded.'
                : null;

            $synced = DB::transaction(function () use ($post, $parsed, $status, $partialReason): array {
                $synced = $this->comments->sync($post, $parsed['comments']);

                $post->forceFill([
                    'comments_collection_status' => $status->value,
                    'comments_collected_at' => now(),
                    'comments_collection_error' => $partialReason,
                ])->save();

                return $synced;
            });

            $notes = [
                'Collected comments for Reddit post t3_'.$post->reddit_id.'.',
            ];

            if ($hasMore) {
                $notes[] = $partialReason.' The provider does not support a more-comments operation.';
            }

            if ($parsed['duplicates'] > 0) {
                $notes[] = $parsed['duplicates'].' duplicate comment(s) were ignored.';
            }

            if ($parsed['ignored'] > 0) {
                $notes[] = $parsed['ignored'].' non-comment item(s) were ignored.';
            }

            $this->logs->complete($log, [
                'comments' => $synced['fetched'],
                'failed' => 0,
            ], $notes);

            return [
                'post_id' => (int) $post->getKey(),
                'status' => $status->value,
                'fetched' => $synced['fetched'],
                'created' => $synced['created'],
                'updated' => $synced['updated'],
                'more' => count($parsed['more']),
                'duplicates' => $parsed['duplicates'],
                'ignored' => $parsed['ignored'],
            ];
        } catch (Throwable $exception) {
            $post->forceFill([
                'comments_collection_status' => CommentCollectionStatus::Failed->value,
                'comments_collection_error' => Str::limit($exception->getMessage(), 2000),
            ])->save();

            if ($log !== null) {
                $this->logs->fail($log, $exception, [], [
                    'Comment collection failed for Reddit post t3_'.$post->reddit_id.'.',
                ]);
            }

            throw $exception;
        } finally {
            $lock->release();
        }
    }

    /**
     * Explicitly refresh a post, including a completed post.
     *
     * @return array{post_id: int, status: string, fetched: int, created: int, updated: int, more: int, duplicates: int, ignored: int}
     */
    public function refresh(RedditPost $post): array
    {
        $post->forceFill([
            'comments_collection_status' => CommentCollectionStatus::Pending->value,
            'comment_collection_attempts' => 0,
            'comments_collection_error' => null,
            'comments_collected_at' => null,
            'comments_collection_started_at' => null,
        ])->save();

        return $this->collect($post);
    }

    /**
     * Collect comments for eligible posts in the configured batch size.
     *
     * @return array{posts: int, completed: int, partial: int, failed: int, comments: int, created: int, updated: int}
     */
    public function collectPending(?int $limit = null): array
    {
        if (! $this->provider->isConfigured()) {
            throw new CommentCollectionException(
                'Reddit comments provider is not configured. Add approved Reddit API credentials first.'
            );
        }

        $limit = max(1, $limit ?? (int) config('comments.batch_size', 25));
        $posts = $this->eligibleQuery()->limit($limit)->get();

        $result = [
            'posts' => 0,
            'completed' => 0,
            'partial' => 0,
            'failed' => 0,
            'comments' => 0,
            'created' => 0,
            'updated' => 0,
        ];

        foreach ($posts as $post) {
            $result['posts']++;

            try {
                $summary = $this->collect($post);

                if (($summary['status'] ?? CommentCollectionStatus::Completed->value) === CommentCollectionStatus::Partial->value) {
                    $result['partial']++;
                } else {
                    $result['completed']++;
                }

                $result['comments'] += $summary['fetched'];
                $result['created'] += $summary['created'];
                $result['updated'] += $summary['updated'];
            } catch (Throwable) {
                $result['failed']++;
            }
        }

        return $result;
    }
}
