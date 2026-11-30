<?php

namespace App\Services\Reddit;

use App\Enums\CommentCollectionStatus;
use App\Models\RedditPost;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CommentCollectionQueryService
{
    public const PER_PAGE = 20;

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, RedditPost>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return RedditPost::query()
            ->with(['subreddit:id,name,display_name'])
            ->withCount('comments')
            ->when(
                ! empty($filters['status']),
                fn ($query) => $query->where('comments_collection_status', $filters['status'])
            )
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * @return array<string, int>
     */
    public function statusCounts(): array
    {
        $stored = RedditPost::query()
            ->select('comments_collection_status', DB::raw('COUNT(*) as total'))
            ->groupBy('comments_collection_status')
            ->pluck('total', 'comments_collection_status');

        $counts = [];

        foreach (CommentCollectionStatus::cases() as $status) {
            $counts[$status->value] = (int) ($stored[$status->value] ?? 0);
        }

        $counts['all'] = array_sum($counts);

        return $counts;
    }
}
