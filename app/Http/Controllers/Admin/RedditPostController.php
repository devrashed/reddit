<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\AnalysisConflictException;
use App\Exceptions\DeepSeekException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReanalyzePostRequest;
use App\Http\Requests\Admin\RedditPostIndexRequest;
use App\Models\RedditPost;
use App\Models\Subreddit;
use App\Services\Ai\RedditPostAnalysisService;
use App\Services\Reddit\RedditPostQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RedditPostController extends Controller
{
    public function __construct(private readonly RedditPostQueryService $posts) {}

    /**
     * Display the collected Reddit posts.
     */
    public function index(RedditPostIndexRequest $request): View|JsonResponse
    {
        $filters = $request->validated();
        $sort = $filters['sort'] ?? RedditPostQueryService::SORT_NEWEST;
        $posts = $this->posts->paginate($filters, $sort);

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('admin.reddit-posts._list', [
                    'posts' => $posts,
                    'filters' => $filters,
                    'sort' => $sort,
                ])->render(),
                'count' => $posts->total(),
            ]);
        }

        return view('admin.reddit-posts.index', [
            'posts' => $posts,
            'filters' => $filters,
            'sort' => $sort,
            'subreddits' => Subreddit::query()
                ->orderBy('name')
                ->get(['id', 'name', 'display_name']),
        ]);
    }

    /**
     * Display a Reddit post.
     */
    public function show(RedditPost $redditPost): View
    {
        $redditPost->load('subreddit:id,name,display_name');

        $latestCompletedVersion = $redditPost->aiAnalyses()
            ->where('analysis_status', 'completed')
            ->latest('version')
            ->value('version');

        return view('admin.reddit-posts.show', [
            'post' => $redditPost,
            'latestAiAnalysisStatus' => $redditPost->aiAnalyses()->latest('id')->value('analysis_status'),
            'latestCompletedAiVersion' => $latestCompletedVersion,
        ]);
    }

    /**
     * Delete a Reddit post and its related records.
     */
    public function destroy(Request $request, RedditPost $redditPost): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()?->can('posts.delete'), 403);

        $redditPost->delete();

        $message = 'Community post deleted.';

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => true,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Delete multiple Reddit posts and their related records.
     */
    public function bulkDestroy(Request $request): JsonResponse|RedirectResponse
    {
        abort_unless($request->user()?->can('posts.delete'), 403);

        $validated = $request->validate([
            'post_ids' => ['required', 'array', 'min:1'],
            'post_ids.*' => ['integer', 'distinct'],
        ]);

        $count = RedditPost::query()
            ->whereIn('id', $validated['post_ids'])
            ->delete();

        $message = $count.' community '.($count === 1 ? 'post' : 'posts').' deleted.';

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => true,
                'count' => $count,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Display a saved analysis report.
     */
    public function analysis(Request $request, RedditPost $redditPost): View
    {
        $request->validate([
            'version' => ['nullable', 'integer', 'min:1'],
        ]);

        $redditPost->load('subreddit:id,name,display_name');

        $versions = $redditPost->aiAnalyses()->latest('version')->get();
        $latestCompleted = $versions->firstWhere('analysis_status', 'completed');

        abort_if($latestCompleted === null, 404);

        $requestedVersion = $request->integer('version') ?: $latestCompleted->version;
        $analysis = $versions->firstWhere('version', $requestedVersion);

        abort_if(
            $analysis === null || $analysis->analysis_status !== 'completed',
            404
        );

        $previousCompleted = $versions->first(
            fn ($version): bool => $version->version < $analysis->version
                && $version->analysis_status === 'completed'
        );

        return view('admin.reddit-posts.analysis', [
            'post' => $redditPost,
            'analysis' => $analysis,
            'versions' => $versions,
            'previousCompleted' => $previousCompleted,
        ]);
    }

    /**
     * Run an initial on-demand analysis.
     */
    public function analyze(
        Request $request,
        RedditPost $redditPost,
        RedditPostAnalysisService $service
    ): JsonResponse {
        abort_unless($request->user()?->can('posts.analyze'), 403);

        return $this->runAnalysis($redditPost, false, $service);
    }

    /**
     * Run an explicitly confirmed re-analysis.
     */
    public function reanalyze(
        ReanalyzePostRequest $request,
        RedditPost $redditPost,
        RedditPostAnalysisService $service
    ): JsonResponse {
        return $this->runAnalysis($redditPost, true, $service);
    }

    private function runAnalysis(
        RedditPost $post,
        bool $reanalyze,
        RedditPostAnalysisService $service
    ): JsonResponse {
        try {
            $analysis = $service->analyze($post, $reanalyze);
        } catch (AnalysisConflictException $exception) {
            return response()->json([
                'status' => 'conflict',
                'message' => $exception->getMessage(),
                'analysis_url' => $exception->analysis !== null
                    ? $this->analysisUrl($post, $exception->analysis->version)
                    : null,
            ], 409);
        } catch (DeepSeekException $exception) {
            return response()->json([
                'status' => 'failed',
                'message' => $exception->getMessage(),
            ], $exception->statusCode);
        }

        return response()->json([
            'status' => 'completed',
            'analysis_id' => $analysis->getKey(),
            'version' => $analysis->version,
            'provider' => $analysis->provider,
            'model' => $analysis->model,
            'tokens' => [
                'prompt' => $analysis->prompt_tokens,
                'completion' => $analysis->completion_tokens,
                'total' => $analysis->total_tokens,
            ],
            'analysis' => $analysis->analysis_result,
            'analysis_url' => $this->analysisUrl($post, $analysis->version),
        ]);
    }

    private function analysisUrl(RedditPost $post, int $version): string
    {
        return route('admin.reddit-posts.analysis', [
            'redditPost' => $post,
            'version' => $version,
        ]);
    }
}
