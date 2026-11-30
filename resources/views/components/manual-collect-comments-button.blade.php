@props(['post', 'providerConfigured' => true, 'compact' => false])

@php
    $status = $post->comments_collection_status;
    $processing = $status === \App\Enums\CommentCollectionStatus::Processing;
    $completed = $status === \App\Enums\CommentCollectionStatus::Completed;
    $formId = 'manual-collect-'.$post->getKey();
    $label = match ($status) {
        \App\Enums\CommentCollectionStatus::Failed,
        \App\Enums\CommentCollectionStatus::Partial => 'Retry Collection',
        \App\Enums\CommentCollectionStatus::Completed => 'Recollect Comments',
        \App\Enums\CommentCollectionStatus::Processing => 'Collecting',
        default => 'Collect Comments',
    };
    $icon = match ($status) {
        \App\Enums\CommentCollectionStatus::Completed => 'bi-arrow-repeat',
        \App\Enums\CommentCollectionStatus::Failed,
        \App\Enums\CommentCollectionStatus::Partial => 'bi-arrow-clockwise',
        default => 'bi-chat-square-text',
    };
@endphp

<span class="d-inline-block" data-manual-collect-container="{{ $post->getKey() }}">
    @if ($processing)
        <button type="button"
                class="btn btn-sm btn-outline-secondary"
                disabled
                title="Comments are currently being collected.">
            <span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
            <span @class(['d-none' => $compact, 'd-xl-inline' => $compact])>Collecting</span>
        </button>
    @else
        <form method="POST"
              action="{{ route('admin.comments-collection.collect', $post) }}"
              id="{{ $formId }}"
              class="d-inline"
              data-manual-collect-form
              data-status-url="{{ route('admin.comments-collection.status', $post) }}"
              data-submit-once>
            @csrf
            <input type="hidden" name="refresh" value="1">

            <button type="submit"
                    class="btn btn-sm {{ $completed ? 'btn-outline-secondary' : 'btn-outline-primary' }}"
                    data-manual-collect
                    aria-label="{{ $label }} for {{ $post->title }}"
                    title="{{ $providerConfigured
                        ? ($completed ? 'Recollect comments for this post.' : 'Collect comments for this post now.')
                        : 'Approved Reddit API credentials are not configured.' }}"
                    @if ($completed)
                        data-confirm="Recollect comments for this post? This will use Reddit API quota."
                        data-confirm-form="#{{ $formId }}"
                        data-confirm-button="Recollect"
                        data-confirm-variant="primary"
                    @endif
                    @disabled(! $providerConfigured)>
                <i class="bi {{ $icon }}" aria-hidden="true"></i>
                <span @class(['d-none' => $compact, 'd-xl-inline' => $compact])>{{ $label }}</span>
            </button>
        </form>
    @endif
</span>
