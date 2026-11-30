@props(['post', 'status', 'completedVersion' => null])

@php
    $aiStatus = \App\Enums\AiAnalysisStatus::fromDatabase($status);
    $hasCompleted = $completedVersion !== null;
    $commentsStatus = $post->comments_collection_status;
    $commentsCompleted = $commentsStatus === \App\Enums\CommentCollectionStatus::Completed;
    $commentsPartial = $commentsStatus === \App\Enums\CommentCollectionStatus::Partial;
    $commentsEligible = $commentsCompleted || $commentsPartial;
    $partialSuffix = $commentsPartial ? ' partial' : '';
    $commentsReadyTitle = $commentsCompleted
        ? 'Analyze the saved comments.'
        : 'Explicitly approve analysis of the partial saved-comment collection.';
    $commentsNotReadyLabel = match ($commentsStatus) {
        \App\Enums\CommentCollectionStatus::Processing => 'Comments processing',
        \App\Enums\CommentCollectionStatus::Failed => 'Comments failed',
        default => 'Awaiting comments',
    };
@endphp

<div class="d-inline-flex flex-wrap justify-content-end align-items-center gap-1">
    @if ($hasCompleted)
        <a href="{{ route('admin.reddit-posts.analysis', ['redditPost' => $post, 'version' => $completedVersion]) }}"
           class="btn btn-sm btn-outline-primary"
           title="View saved analysis">
            <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>
            View Analysis
        </a>
    @endif

    @if ($aiStatus->isProcessing())
        <button type="button" class="btn btn-sm btn-outline-secondary" disabled>
            <span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
            Analysis in progress
        </button>
    @elseif ($hasCompleted)
        @if ($commentsEligible)
            <button type="button"
                    class="btn btn-sm btn-outline-secondary"
                    data-reanalyze-post
                    data-url="{{ route('admin.reddit-posts.reanalyze', $post) }}"
                    data-post-title="{{ $post->title }}"
                    @if ($commentsPartial) data-approve-partial="1" @endif
                    title="Re-analyze this post: {{ $commentsReadyTitle }}">
                <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>
                Re-analyze{{ $partialSuffix }}
            </button>
        @else
            <button type="button"
                    class="btn btn-sm btn-outline-secondary"
                    disabled
                    title="Comments collection status: {{ $commentsStatus?->label() ?? 'unknown' }}. Complete collection before re-analysis.">
                <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
                {{ $commentsNotReadyLabel }}
            </button>
        @endif
    @elseif ($commentsEligible)
        <button type="button"
                class="btn btn-sm btn-primary"
                data-analyze-post
                data-url="{{ route('admin.reddit-posts.analyze', $post) }}"
                @if ($commentsPartial) data-approve-partial="1" @endif
                title="{{ $commentsReadyTitle }}: {{ $post->title }}">
            <i class="bi {{ $aiStatus === \App\Enums\AiAnalysisStatus::Failed ? 'bi-arrow-clockwise' : 'bi-cpu' }} me-1" aria-hidden="true"></i>
            {{ $aiStatus === \App\Enums\AiAnalysisStatus::Failed ? 'Retry'.$partialSuffix.' analysis' : 'Analyze'.$partialSuffix }}
        </button>
    @else
        <button type="button"
                class="btn btn-sm btn-outline-secondary"
                disabled
                title="Comments collection status: {{ $commentsStatus?->label() ?? 'unknown' }}. Complete collection before AI analysis.">
            <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
            {{ $commentsNotReadyLabel }}
        </button>
    @endif
</div>
