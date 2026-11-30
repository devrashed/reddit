<?php

namespace App\Jobs;

use App\Enums\CommentCollectionStatus;
use App\Exceptions\CommentCollectionException;
use App\Models\RedditPost;
use App\Services\Reddit\RedditCommentCollector;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class CollectRedditPostComments implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries;

    /**
     * @var list<int>
     */
    public array $backoff;

    public int $timeout;

    public int $uniqueFor;

    public function __construct(
        public int $postId,
        public bool $refresh = false
    ) {
        $this->tries = max(1, (int) config('comments.max_attempts', 3));
        $this->backoff = array_values(array_map(
            static fn (mixed $seconds): int => max(1, (int) $seconds),
            (array) config('comments.backoff', [60, 300, 900])
        ));
        $this->timeout = max(30, (int) config('comments.job_timeout', 120));
        $this->uniqueFor = max(60, (int) config('comments.unique_for', 3600));
    }

    public function uniqueId(): string
    {
        return 'reddit-comments-post-'.$this->postId;
    }

    /**
     * @return list<object>
     */
    public function middleware(): array
    {
        return [
            (new RateLimited('reddit-comments'))->releaseAfter(30),
            (new WithoutOverlapping('reddit-comments:'.$this->postId))
                ->releaseAfter(60)
                ->expireAfter(max(60, (int) config('comments.lock_seconds', 600))),
        ];
    }

    public function handle(RedditCommentCollector $collector): void
    {
        $post = RedditPost::query()->find($this->postId);

        if ($post === null) {
            return;
        }

        if (! $this->refresh && $post->comments_collection_status === CommentCollectionStatus::Completed) {
            return;
        }

        $maxAttempts = max(1, (int) config('comments.max_attempts', 3));

        if (! $this->refresh && $post->comment_collection_attempts >= $maxAttempts) {
            return;
        }

        try {
            $this->refresh
                ? $collector->refresh($post)
                : $collector->collect($post);
        } catch (CommentCollectionException $exception) {
            if (! $exception->retryable) {
                $this->fail($exception);

                return;
            }

            throw $exception;
        }
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Reddit comment collection job failed.', [
            'post_id' => $this->postId,
            'error' => Str::limit($exception->getMessage(), 1000),
        ]);
    }
}
