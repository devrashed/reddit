<?php

namespace App\Console\Commands;

use App\Enums\SubredditStatus;
use App\Models\Subreddit;
use App\Services\Reddit\PostQualificationService;
use Illuminate\Console\Command;

class RecheckPendingRedditPosts extends Command
{
    protected $signature = 'reddit:recheck-pending-posts
                            {--subreddit= : Recheck only the given subreddit ID}';

    protected $description = 'Re-evaluate stored pending Reddit posts against the qualification rules';

    public function handle(PostQualificationService $qualification): int
    {
        $subredditId = $this->option('subreddit');

        $query = Subreddit::query()
            ->where('status', SubredditStatus::Active->value)
            ->when(
                $subredditId !== null && $subredditId !== '',
                fn ($builder) => $builder->whereKey((int) $subredditId)
            )
            ->orderBy('id');

        $checked = 0;
        $subreddits = 0;

        $query->eachById(function (Subreddit $subreddit) use ($qualification, &$checked, &$subreddits): void {
            $checked += $qualification->recheckPending($subreddit);
            $subreddits++;
        });

        $this->info("Rechecked {$checked} pending post(s) across {$subreddits} subreddit(s).");

        return self::SUCCESS;
    }
}
