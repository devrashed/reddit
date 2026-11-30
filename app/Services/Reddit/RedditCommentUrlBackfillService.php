<?php

namespace App\Services\Reddit;

use App\Models\RedditPost;

class RedditCommentUrlBackfillService
{
    public function __construct(private readonly RedditCommentUrlGenerator $generator) {}

    /**
     * Fill missing comment URLs without changing any other post data.
     *
     * @return array{scanned: int, updated: int}
     */
    public function run(int $chunkSize = 500): array
    {
        $scanned = 0;
        $updated = 0;

        RedditPost::query()
            ->where(static function ($query): void {
                $query->whereNull('comment_url')->orWhere('comment_url', '');
            })
            ->orderBy('id')
            ->chunkById(max(1, $chunkSize), function ($posts) use (&$scanned, &$updated): void {
                foreach ($posts as $post) {
                    $scanned++;
                    $commentUrl = $this->generator->generate($post->post_url, $post->permalink);

                    if ($commentUrl === null) {
                        continue;
                    }

                    $post->forceFill(['comment_url' => $commentUrl])->save();
                    $updated++;
                }
            });

        return [
            'scanned' => $scanned,
            'updated' => $updated,
        ];
    }
}
