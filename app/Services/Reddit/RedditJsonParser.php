<?php

namespace App\Services\Reddit;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use JsonException;

class RedditJsonParser
{
    public function __construct(private readonly RedditCommentUrlGenerator $commentUrls) {}

    /**
     * Parse a complete Reddit listing JSON response.
     *
     * @return array{received: int, ignored: int, posts: list<array<string, mixed>>}
     */
    public function parse(string $json): array
    {
        $json = trim($json);

        if (str_starts_with($json, "\xEF\xBB\xBF")) {
            $json = substr($json, 3);
        }

        try {
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ValidationException::withMessages([
                'json' => 'The pasted content is not valid JSON. Paste the complete Reddit JSON response.',
            ]);
        }

        if (
            ! is_array($decoded)
            || ! is_array($decoded['data'] ?? null)
            || ! is_array($decoded['data']['children'] ?? null)
        ) {
            throw ValidationException::withMessages([
                'json' => 'The Reddit JSON response must include a data.children array.',
            ]);
        }

        return $this->parseChildren($decoded['data']['children']);
    }

    /**
     * Extract post records from Reddit listing children.
     *
     * @param  list<mixed>  $children
     * @return array{received: int, ignored: int, posts: list<array<string, mixed>>}
     */
    public function parseChildren(array $children): array
    {
        $posts = [];

        foreach ($children as $child) {
            $post = $this->parseChild($child);

            if ($post !== null) {
                $posts[] = $post;
            }
        }

        return [
            'received' => count($children),
            'ignored' => count($children) - count($posts),
            'posts' => $posts,
        ];
    }

    /**
     * Map one Reddit post's data object to existing reddit_posts columns.
     *
     * @return array<string, mixed>|null
     */
    private function parseChild(mixed $child): ?array
    {
        if (! is_array($child) || ! is_array($child['data'] ?? null)) {
            return null;
        }

        $kind = $child['kind'] ?? null;

        if ($kind !== null && $kind !== 't3') {
            return null;
        }

        $data = $child['data'];
        $redditId = trim((string) ($data['id'] ?? ''));
        $title = trim((string) ($data['title'] ?? ''));
        $createdUtc = (int) ($data['created_utc'] ?? 0);
        $selftext = isset($data['selftext']) ? (string) $data['selftext'] : null;
        $author = isset($data['author']) ? (string) $data['author'] : null;

        if ($redditId === '' || $title === '' || $createdUtc <= 0) {
            return null;
        }

        if (
            mb_strlen($redditId) > 255
            || mb_strlen($title) > 300
            || ($author !== null && mb_strlen($author) > 255)
        ) {
            return null;
        }

        $upvoteRatio = null;

        if (isset($data['upvote_ratio']) && is_numeric($data['upvote_ratio'])) {
            $upvoteRatio = min(1, max(0, round((float) $data['upvote_ratio'], 4)));
        }

        $permalink = filled($data['permalink'] ?? null) ? (string) $data['permalink'] : null;
        $postUrl = filled($data['url'] ?? null) ? (string) $data['url'] : null;

        return [
            'reddit_id' => $redditId,
            'title' => $title,
            'selftext' => $selftext,
            'author' => $author,
            'score' => (int) ($data['score'] ?? 0),
            'num_comments' => max(0, (int) ($data['num_comments'] ?? 0)),
            'upvote_ratio' => $upvoteRatio,
            'permalink' => $permalink,
            'post_url' => $postUrl,
            'comment_url' => $this->commentUrls->generate($postUrl, $permalink),
            'is_self' => (bool) ($data['is_self'] ?? false),
            'reddit_created_at' => CarbonImmutable::createFromTimestampUTC($createdUtc)
                ->setTimezone((string) config('app.timezone')),
            'raw_data' => $data,
        ];
    }
}
