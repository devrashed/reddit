<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportRedditJsonRequest;
use App\Models\Subreddit;
use App\Services\Reddit\RedditJsonImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RedditImportController extends Controller
{
    public function __construct(private readonly RedditJsonImportService $imports) {}

    /**
     * Display the manual Reddit JSON import page.
     */
    public function index(): View
    {
        return view('admin.reddit-import.index', [
            'subreddits' => Subreddit::query()
                ->orderBy('name')
                ->get(['id', 'name', 'display_name']),
        ]);
    }

    /**
     * Import posts from a pasted Reddit listing JSON response.
     */
    public function store(ImportRedditJsonRequest $request): JsonResponse|RedirectResponse
    {
        $subreddit = Subreddit::query()->findOrFail($request->validated('subreddit_id'));

        try {
            $summary = $this->imports->import($subreddit, (string) $request->validated('json'));
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            $message = 'The community JSON could not be imported. Please verify the payload and try again.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 500);
            }

            return back()->with('error', $message);
        }

        $hasFailures = $summary['failed'] > 0;
        $failedSuffix = $hasFailures
            ? sprintf(', %s failed', number_format($summary['failed']))
            : '';

        $message = sprintf(
            '%s for r/%s: %s total found, %s new, %s duplicate(s) skipped, %s invalid skipped%s.',
            $hasFailures ? 'Import completed with issues' : 'Import complete',
            $summary['subreddit_name'],
            number_format($summary['received']),
            number_format($summary['imported']),
            number_format($summary['duplicates']),
            number_format($summary['ignored']),
            $failedSuffix
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'summary' => $summary,
                'summary_html' => view('admin.reddit-import._summary', ['summary' => $summary])->render(),
            ]);
        }

        return redirect()
            ->route('admin.reddit-import.index')
            ->with('success', $message)
            ->with('import_summary', $summary);
    }
}
