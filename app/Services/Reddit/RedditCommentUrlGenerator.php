<?php

namespace App\Services\Reddit;

class RedditCommentUrlGenerator
{
    /**
     * @var list<string>
     */
    private const REDDIT_HOSTS = [
        'reddit.com',
        'www.reddit.com',
        'old.reddit.com',
        'np.reddit.com',
        'm.reddit.com',
    ];

    /**
     * Generate a canonical Reddit comments JSON URL.
     *
     * Permalink is preferred because post_url may point to an external link.
     */
    public function generate(?string $postUrl, ?string $permalink = null): ?string
    {
        $path = $this->normalizePath($permalink) ?? $this->normalizePath($postUrl);

        return $path === null ? null : 'https://www.reddit.com'.$path.'/.json';
    }

    private function normalizePath(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if ($value === '') {
            return null;
        }

        if (str_starts_with($value, '//')) {
            $value = 'https:'.$value;
        }

        if (! str_starts_with($value, '/')) {
            if (preg_match('#^r/#i', $value) === 1) {
                $value = '/'.$value;
            } else {
                if (preg_match('#^(?:www\.|old\.|np\.|m\.)?reddit\.com/#i', $value) === 1) {
                    $value = 'https://'.$value;
                }

                if (preg_match('#^[a-z][a-z0-9+.-]*://#i', $value) !== 1) {
                    return null;
                }

                $parts = parse_url($value);

                if ($parts === false || ! in_array(strtolower($parts['host'] ?? ''), self::REDDIT_HOSTS, true)) {
                    return null;
                }

                $value = $parts['path'] ?? '';
            }
        }

        $path = preg_replace('/[?#].*$/', '', $value) ?? $value;
        $path = preg_replace('#/+#', '/', $path) ?? $path;
        $path = '/'.ltrim($path, '/');
        $path = preg_replace('#/\.json/?$#i', '', $path) ?? $path;
        $path = rtrim($path, '/');

        if (preg_match('#^/r/[a-z0-9_]+/comments/[a-z0-9]+(?:/[^/]+)?$#i', $path) !== 1) {
            return null;
        }

        return $path;
    }
}
