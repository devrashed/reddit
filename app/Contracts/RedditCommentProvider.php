<?php

namespace App\Contracts;

use App\Models\RedditPost;

interface RedditCommentProvider
{
    /**
     * Return a decoded Reddit comment payload for the post.
     *
     * @return array<mixed>
     */
    public function fetch(RedditPost $post): array;

    public function isConfigured(): bool;

    public function name(): string;
}
