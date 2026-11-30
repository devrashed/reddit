<?php

namespace App\Console\Commands;

use App\Enums\CommentCollectionStatus;
use App\Exceptions\CommentCollectionException;
use App\Jobs\CollectRedditPostComments;
use App\Models\RedditPost;
use App\Services\Reddit\CommentCollectionSettings;
use App\Services\Reddit\RedditCommentCollector;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class CollectRedditComments extends Command
{
    public const LAST_DISPATCH_CACHE_KEY = 'reddit-comments:last-scheduled-dispatch';

    protected $signature = 'reddit:collect-comments
                            {--scheduled : Run as the automatic scheduler dispatch}
                            {--limit= : Maximum number of eligible posts to dispatch}
                            {--post= : Dispatch one Reddit post ID}
                            {--refresh : Explicitly refresh a completed post or reset retries}';

    protected $description = 'Dispatch queued comment collection jobs for eligible Reddit posts';

    public function handle(
        RedditCommentCollector $collector,
        CommentCollectionSettings $settings
    ): int {
        try {
            $scheduled = (bool) $this->option('scheduled');

            if ($scheduled) {
                if (! $settings->enabled()) {
                    return self::SUCCESS;
                }

                $intervalMinutes = $settings->intervalMinutes();
                $lastDispatchedAt = (int) Cache::get(self::LAST_DISPATCH_CACHE_KEY, 0);

                if ($lastDispatchedAt > 0
                    && now()->timestamp < $lastDispatchedAt + ($intervalMinutes * 60)) {
                    return self::SUCCESS;
                }
            }

            if (! $collector->isConfigured()) {
                $this->error('Reddit comments provider is not configured. Add approved Reddit API credentials first.');

                return self::FAILURE;
            }

            $postId = $this->option('post');
            $refresh = (bool) $this->option('refresh');

            if ($refresh && $postId === null) {
                $this->error('The --refresh option requires --post=ID.');

                return self::FAILURE;
            }

            if ($postId !== null) {
                $post = RedditPost::query()->find((int) $postId);

                if ($post === null) {
                    $this->error('Reddit post not found.');

                    return self::FAILURE;
                }

                if (! $refresh && $post->comments_collection_status === CommentCollectionStatus::Completed) {
                    $this->error('This post is already completed. Use --refresh to collect it again explicitly.');

                    return self::FAILURE;
                }

                $maxAttempts = max(1, (int) config('comments.max_attempts', 3));

                if (! $refresh && $post->comment_collection_attempts >= $maxAttempts) {
                    $this->error('This post reached the collection attempt limit. Use --refresh to reset it explicitly.');

                    return self::FAILURE;
                }

                CollectRedditPostComments::dispatch($post->getKey(), $refresh);

                $this->info(sprintf(
                    'Queued comment collection job for post %d%s.',
                    $post->getKey(),
                    $refresh ? ' with refresh' : ''
                ));

                return self::SUCCESS;
            }

            $limit = $this->option('limit');
            $limit = $limit === null
                ? max(1, (int) config('comments.batch_size', 25))
                : max(1, (int) $limit);

            $postIds = $collector->eligibleQuery()->limit($limit)->pluck('id');

            foreach ($postIds as $id) {
                CollectRedditPostComments::dispatch((int) $id);
            }

            if ($scheduled) {
                Cache::put(
                    self::LAST_DISPATCH_CACHE_KEY,
                    now()->timestamp,
                    now()->addDays(7)
                );
            }

            $this->info(sprintf('Dispatched %d comment collection job(s).', $postIds->count()));

            return self::SUCCESS;
        } catch (CommentCollectionException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
