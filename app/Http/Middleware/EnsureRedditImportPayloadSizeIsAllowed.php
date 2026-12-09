<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRedditImportPayloadSizeIsAllowed
{
    /**
     * Reject oversized import requests before validation or database work.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('admin/community-import') || ! $request->isMethod('post')) {
            return $next($request);
        }

        $contentLength = (int) $request->server('CONTENT_LENGTH', 0);

        if ($contentLength <= 0) {
            return $next($request);
        }

        $serverLimit = $this->iniBytes((string) ini_get('post_max_size'));
        $applicationLimit = max(0, (int) config('reddit.import_max_request_bytes', 16_000_000));
        $limits = array_values(array_filter(
            [$serverLimit, $applicationLimit],
            static fn (int $limit): bool => $limit > 0
        ));

        if ($limits === []) {
            return $next($request);
        }

        $limit = min($limits);

        if ($contentLength <= $limit) {
            return $next($request);
        }

        $limitMb = number_format($limit / 1048576, 1);
        $message = "The JSON payload is too large. This server accepts at most {$limitMb} MB per import request. Reduce the JSON size or raise PHP post_max_size and the application import limit.";

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 413);
        }

        return response($message, 413);
    }

    private function iniBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '0' || $value === '-1') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (float) $value;

        return match ($unit) {
            'g' => (int) ($number * 1024 ** 3),
            'm' => (int) ($number * 1024 ** 2),
            'k' => (int) ($number * 1024),
            default => (int) $number,
        };
    }
}
