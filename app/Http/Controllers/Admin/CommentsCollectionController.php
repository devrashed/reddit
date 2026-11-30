<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CommentCollectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CollectCommentsRequest;
use App\Http\Requests\Admin\CommentsCollectionIndexRequest;
use App\Jobs\CollectRedditPostComments;
use App\Models\RedditPost;
use App\Services\Reddit\CommentCollectionQueryService;
use App\Services\Reddit\RedditCommentCollector;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class CommentsCollectionController extends Controller
{
    public function index(
        CommentsCollectionIndexRequest $request,
        CommentCollectionQueryService $posts,
        RedditCommentCollector $collector
    ): View {
        $filters = $request->validated();

        return view('admin.comments-collection.index', [
            'posts' => $posts->paginate($filters),
            'filters' => $filters,
            'statusCounts' => $posts->statusCounts(),
            'statuses' => CommentCollectionStatus::cases(),
            'providerConfigured' => $collector->isConfigured(),
        ]);
    }

    public function collectNow(
        CollectCommentsRequest $request,
        RedditPost $redditPost,
        RedditCommentCollector $collector
    ): JsonResponse|RedirectResponse {
        if (! $collector->isConfigured()) {
            return $this->errorResponse($request, 'Approved Reddit API credentials are not configured.');
        }

        $status = $redditPost->comments_collection_status;

        if ($status === CommentCollectionStatus::Processing) {
            return $this->errorResponse($request, 'Comments are already being collected for this post.');
        }

        if ($status === CommentCollectionStatus::Completed && ! $request->boolean('refresh')) {
            return $this->errorResponse($request, 'This post is already completed. Explicitly confirm recollection.');
        }

        if (! in_array($status, [
            CommentCollectionStatus::Pending,
            CommentCollectionStatus::Failed,
            CommentCollectionStatus::Partial,
            CommentCollectionStatus::Completed,
        ], true)) {
            return $this->errorResponse($request, 'This post is not eligible for manual comment collection.');
        }

        return $this->queueRefresh(
            $request,
            $redditPost,
            $status === CommentCollectionStatus::Completed
                ? 'Comment recollection queued for this post.'
                : 'Comment collection queued for this post.'
        );
    }

    public function status(
        RedditPost $redditPost,
        RedditCommentCollector $collector
    ): JsonResponse {
        $status = $redditPost->comments_collection_status;

        return response()->json([
            'status' => $status->value,
            'label' => $status->label(),
            'badge_class' => $status->badgeClass(),
            'status_html' => view('admin.comments-collection._status-badge', [
                'post' => $redditPost,
            ])->render(),
            'button_html' => view('admin.comments-collection._manual-button', [
                'post' => $redditPost,
                'providerConfigured' => $collector->isConfigured(),
            ])->render(),
            'attempts' => (int) $redditPost->comment_collection_attempts,
            'last_collection' => $redditPost->comments_collected_at?->format('d M Y, H:i') ?? '—',
            'error' => $redditPost->comments_collection_error,
            'terminal' => in_array($status, [
                CommentCollectionStatus::Completed,
                CommentCollectionStatus::Partial,
                CommentCollectionStatus::Failed,
            ], true),
        ]);
    }

    public function retry(
        Request $request,
        RedditPost $redditPost,
        RedditCommentCollector $collector
    ): JsonResponse|RedirectResponse {
        if (! $collector->isConfigured()) {
            return $this->errorResponse($request, 'Approved Reddit API credentials are not configured.');
        }

        if (! in_array($redditPost->comments_collection_status, [
            CommentCollectionStatus::Failed,
            CommentCollectionStatus::Partial,
        ], true)) {
            return $this->errorResponse($request, 'Only failed or partial posts can be retried.');
        }

        return $this->queueRefresh($request, $redditPost, 'Retry queued for this post.');
    }

    public function recollect(
        Request $request,
        RedditPost $redditPost,
        RedditCommentCollector $collector
    ): JsonResponse|RedirectResponse {
        if (! $collector->isConfigured()) {
            return $this->errorResponse($request, 'Approved Reddit API credentials are not configured.');
        }

        if ($redditPost->comments_collection_status !== CommentCollectionStatus::Completed) {
            return $this->errorResponse($request, 'Only completed posts can be recollected.');
        }

        return $this->queueRefresh($request, $redditPost, 'Comment recollection queued for this post.');
    }

    private function queueRefresh(
        Request $request,
        RedditPost $post,
        string $message
    ): JsonResponse|RedirectResponse {
        try {
            CollectRedditPostComments::dispatch($post->getKey(), true);
        } catch (Throwable $exception) {
            report($exception);

            return $this->errorResponse($request, 'The comment collection job could not be queued.', 500);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'post_id' => (int) $post->getKey(),
                'queued' => true,
                'status_label' => CommentCollectionStatus::Processing->label(),
                'badge_class' => CommentCollectionStatus::Processing->badgeClass(),
            ]);
        }

        return back()->with('success', $message);
    }

    private function errorResponse(
        Request $request,
        string $message,
        int $status = 422
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->with('error', $message);
    }
}
