<?php

namespace App\Services\Reddit;

use App\Enums\PostQualificationStatus;
use App\Models\RedditPost;
use App\Models\Subreddit;
use Illuminate\Support\Facades\DB;

class PostQualificationService
{
    public function __construct(private readonly PostQualificationSettings $settings) {}

    /**
     * Qualify pending posts that meet both engagement thresholds.
     *
     * Posts that do not meet both thresholds remain pending so they can be
     * re-evaluated after later metric updates.
     *
     * @return int Number of posts newly qualified
     */
    public function qualify(Subreddit $subreddit): int
    {
        $settings = $this->settings->all();
        $minUpvotes = $settings[PostQualificationSettings::KEY_MIN_UPVOTES];
        $minComments = $settings[PostQualificationSettings::KEY_MIN_COMMENTS];

        return RedditPost::query()
            ->where('subreddit_id', $subreddit->getKey())
            ->where('qualification_status', PostQualificationStatus::Pending->value)
            ->where('score', '>=', $minUpvotes)
            ->where('num_comments', '>=', $minComments)
            ->update([
                'qualification_status' => PostQualificationStatus::Qualified->value,
                'qualified_at' => now(),
            ]);
    }

    /**
     * Re-evaluate stored pending posts against the current qualification rules.
     *
     * This preserves pending-post rechecking without contacting Reddit. Metrics
     * are refreshed by the data source before this method is called.
     *
     * @return int Number of pending posts checked
     */
    public function recheckPending(Subreddit $subreddit): int
    {
        $maxPosts = max(0, (int) config('reddit.pending_recheck_max_posts', 300));

        if ($maxPosts === 0) {
            return 0;
        }

        $batchSize = max(1, min(100, (int) config('reddit.pending_recheck_batch_size', 100)));
        $settings = $this->settings->all();
        $minUpvotes = $settings[PostQualificationSettings::KEY_MIN_UPVOTES];
        $minComments = $settings[PostQualificationSettings::KEY_MIN_COMMENTS];

        $pendingPosts = RedditPost::query()
            ->where('subreddit_id', $subreddit->getKey())
            ->where('qualification_status', PostQualificationStatus::Pending->value)
            ->orderBy('pending_rechecked_at')
            ->orderBy('id')
            ->limit($maxPosts)
            ->get(['id', 'score', 'num_comments']);

        if ($pendingPosts->isEmpty()) {
            return 0;
        }

        $checkedAt = now();
        $qualifyingIds = $pendingPosts
            ->filter(static fn (RedditPost $post): bool => $post->score >= $minUpvotes
                && $post->num_comments >= $minComments)
            ->pluck('id');

        DB::transaction(function () use ($pendingPosts, $qualifyingIds, $checkedAt, $batchSize): void {
            if ($qualifyingIds->isNotEmpty()) {
                RedditPost::query()
                    ->whereIn('id', $qualifyingIds->all())
                    ->where('qualification_status', PostQualificationStatus::Pending->value)
                    ->update([
                        'qualification_status' => PostQualificationStatus::Qualified->value,
                        'qualified_at' => $checkedAt,
                        'pending_rechecked_at' => $checkedAt,
                    ]);
            }

            foreach ($pendingPosts->pluck('id')->chunk($batchSize) as $batch) {
                RedditPost::query()
                    ->whereIn('id', $batch->all())
                    ->where('qualification_status', PostQualificationStatus::Pending->value)
                    ->update(['pending_rechecked_at' => $checkedAt]);
            }
        });

        return $pendingPosts->count();
    }
}
