<?php

namespace App\Services\Reddit;

use App\Models\CollectionLog;
use App\Models\Subreddit;
use Illuminate\Validation\ValidationException;
use Throwable;

class RedditJsonImportService
{
    public function __construct(
        private readonly RedditJsonParser $parser,
        private readonly RedditPostSyncService $posts,
        private readonly PostQualificationService $qualification,
        private readonly CollectionLogService $logs
    ) {}

    /**
     * Import stored Reddit posts from a pasted listing JSON response.
     *
     * @return array{subreddit_id: int, subreddit_name: string, received: int, imported: int, created: int, duplicates: int, qualified: int, ignored: int, failed: int, log_id: int}
     */
    public function import(Subreddit $subreddit, string $json): array
    {
        $parsed = $this->parser->parse($json);
        $received = $parsed['received'];

        if ($received === 0) {
            throw ValidationException::withMessages([
                'json' => 'The community JSON response does not contain any posts. Paste a listing response that includes data.children.',
            ]);
        }

        $log = $this->logs->start($subreddit, CollectionLog::TYPE_IMPORT);

        try {
            $result = $this->posts->importParsed($subreddit, $parsed['posts']);

            if ($result['fetched'] === 0) {
                throw ValidationException::withMessages([
                    'json' => 'No valid community posts were found. Each post needs an id, title, and created_utc value.',
                ]);
            }

            $newlyQualified = $this->qualification->qualify($subreddit);
            $duplicates = $result['duplicates'];
            $failed = $result['failed'];
            $ignored = $parsed['ignored'] + $result['skipped'];

            $notes = ["Manual JSON import received {$received} item(s)."];

            if ($duplicates > 0) {
                $notes[] = "{$duplicates} duplicate post(s) were skipped.";
            }

            if ($ignored > 0) {
                $notes[] = "{$ignored} item(s) were ignored because they were not valid post entries.";
            }

            if ($failed > 0) {
                $notes[] = "{$failed} record(s) failed to insert.";
            }

            $this->logs->complete($log, [
                'fetched' => $result['fetched'],
                'created' => $result['inserted'],
                'updated' => 0,
                'qualified' => $newlyQualified,
                'newly_qualified' => $newlyQualified,
                'comments' => 0,
                'failed' => $failed,
            ], $notes);

            return [
                'subreddit_id' => (int) $subreddit->getKey(),
                'subreddit_name' => (string) $subreddit->name,
                'received' => $received,
                'imported' => $result['inserted'],
                'created' => $result['inserted'],
                'duplicates' => $duplicates,
                'qualified' => $newlyQualified,
                'ignored' => $ignored,
                'failed' => $failed,
                'log_id' => (int) $log->getKey(),
            ];
        } catch (Throwable $exception) {
            $this->logs->fail($log, $exception, [], ['Manual JSON import failed.']);

            throw $exception;
        }
    }
}
