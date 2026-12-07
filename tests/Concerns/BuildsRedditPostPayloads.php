<?php

namespace Tests\Concerns;

trait BuildsRedditPostPayloads
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function postData(string $id, array $overrides = []): array
    {
        return array_merge([
            'id' => $id,
            'title' => 'Post '.$id,
            'selftext' => 'Body '.$id,
            'author' => 'author_'.$id,
            'score' => 5,
            'num_comments' => 3,
            'permalink' => "/r/SaaS/comments/{$id}/post_{$id}/",
            'url' => "https://www.reddit.com/r/SaaS/comments/{$id}/post_{$id}/",
            'created_utc' => now()->subDay()->timestamp,
            'is_self' => true,
            'upvote_ratio' => 0.92,
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function postChild(string $id, array $overrides = []): array
    {
        return ['kind' => 't3', 'data' => $this->postData($id, $overrides)];
    }
}
