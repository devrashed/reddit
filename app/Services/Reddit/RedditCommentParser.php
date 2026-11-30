<?php

namespace App\Services\Reddit;

use App\Exceptions\CommentCollectionException;
use Carbon\CarbonImmutable;

class RedditCommentParser
{
    /**
     * @return array{comments: list<array<string, mixed>>, more: list<array{ids: list<string>, parent_id: string|null, depth: int}>, received: int, ignored: int, duplicates: int}
     */
    public function parse(array $payload): array
    {
        $comments = [];
        $more = [];
        $seen = [];
        $received = 0;
        $ignored = 0;
        $duplicates = 0;

        $this->walk(
            $this->extractChildren($payload),
            0,
            $comments,
            $more,
            $seen,
            $received,
            $ignored,
            $duplicates
        );

        return [
            'comments' => $comments,
            'more' => $more,
            'received' => $received,
            'ignored' => $ignored,
            'duplicates' => $duplicates,
        ];
    }

    /**
     * @return list<mixed>
     */
    private function extractChildren(array $payload): array
    {
        if (is_array($payload['data']['children'] ?? null)) {
            return $payload['data']['children'];
        }

        if (array_is_list($payload)) {
            $candidates = [];

            foreach ($payload as $listing) {
                if (is_array($listing) && is_array($listing['data']['children'] ?? null)) {
                    $candidates[] = $listing['data']['children'];
                }
            }

            foreach ($candidates as $children) {
                foreach ($children as $child) {
                    if (is_array($child) && in_array($child['kind'] ?? null, ['t1', 'more'], true)) {
                        return $children;
                    }
                }
            }

            if ($candidates !== []) {
                return $candidates[count($candidates) - 1];
            }
        }

        throw new CommentCollectionException(
            'The Reddit comments response does not contain a valid comments listing.'
        );
    }

    /**
     * @param  list<mixed>  $children
     * @param  list<array<string, mixed>>  $comments
     * @param  list<array{ids: list<string>, parent_id: string|null, depth: int}>  $more
     * @param  array<string, true>  $seen
     */
    private function walk(
        array $children,
        int $depth,
        array &$comments,
        array &$more,
        array &$seen,
        int &$received,
        int &$ignored,
        int &$duplicates
    ): void {
        foreach ($children as $child) {
            if (! is_array($child) || ! is_array($child['data'] ?? null)) {
                $ignored++;

                continue;
            }

            $kind = $child['kind'] ?? null;
            $data = $child['data'];

            if ($kind === 'more') {
                $more[] = [
                    'ids' => $this->moreIds($data),
                    'parent_id' => filled($data['parent_id'] ?? null) ? (string) $data['parent_id'] : null,
                    'depth' => $depth,
                ];

                continue;
            }

            if ($kind !== 't1') {
                $ignored++;

                continue;
            }

            $received++;
            $comment = $this->normalize($data, $depth);

            if ($comment === null) {
                $ignored++;
            } else {
                $id = $comment['reddit_comment_id'];

                if (isset($seen[$id])) {
                    $duplicates++;
                } else {
                    $seen[$id] = true;
                    $comments[] = $comment;
                }
            }

            $replies = $data['replies'] ?? null;

            if (is_array($replies)) {
                $nested = $replies['data']['children'] ?? $replies['children'] ?? null;

                if (is_array($nested)) {
                    $this->walk(
                        $nested,
                        $depth + 1,
                        $comments,
                        $more,
                        $seen,
                        $received,
                        $ignored,
                        $duplicates
                    );
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private function normalize(array $data, int $depth): ?array
    {
        $redditId = trim((string) ($data['id'] ?? ''));

        if (str_starts_with($redditId, 't1_')) {
            $redditId = substr($redditId, 3);
        }

        if ($redditId === '') {
            return null;
        }

        $createdUtc = (int) ($data['created_utc'] ?? 0);

        return [
            'reddit_comment_id' => $redditId,
            'parent_id' => filled($data['parent_id'] ?? null) ? (string) $data['parent_id'] : null,
            'author' => isset($data['author']) ? (string) $data['author'] : null,
            'body' => isset($data['body']) ? (string) $data['body'] : null,
            'score' => (int) ($data['score'] ?? 0),
            'link_id' => filled($data['link_id'] ?? null) ? (string) $data['link_id'] : null,
            'permalink' => filled($data['permalink'] ?? null) ? (string) $data['permalink'] : null,
            'depth' => max(0, $depth),
            'reddit_created_at' => $createdUtc > 0
                ? CarbonImmutable::createFromTimestampUTC($createdUtc)
                    ->setTimezone((string) config('app.timezone'))
                : null,
            'raw_data' => $data,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function moreIds(array $data): array
    {
        $ids = $data['children'] ?? [];

        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }

        if (! is_array($ids)) {
            return [];
        }

        return array_values(array_filter(
            array_map(
                static fn (mixed $id): string => is_scalar($id) ? trim((string) $id) : '',
                $ids
            ),
            static fn (string $id): bool => $id !== ''
        ));
    }
}
