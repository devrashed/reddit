@php
    $activeStatus = $filters['status'] ?? '';
    $totalPosts = $statusCounts['all'] ?? 0;
@endphp

<x-layouts.admin title="Comments Collection">
    <x-breadcrumb :items="[['label' => 'Overview', 'url' => route('admin.dashboard')], ['label' => 'Comments Collection']]" />

    <x-page-header
        title="Comments Collection"
        subtitle="Monitor saved comments, collection status, retries, and collection errors."
    >
        <x-slot:actions>
            <a href="{{ route('admin.reddit-posts.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i> Reddit Posts
            </a>
        </x-slot:actions>
    </x-page-header>

    @if (! $providerConfigured)
        <div class="alert alert-warning admin-alert d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            <div>
                <strong>Approved Reddit API credentials are not configured.</strong>
                Retry and recollect actions are disabled until the Reddit API credentials are added.
            </div>
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route('admin.comments-collection.index') }}"
               class="btn btn-sm {{ $activeStatus === '' ? 'btn-primary' : 'btn-outline-secondary' }}">
                All
                <span class="badge text-bg-light ms-1">{{ number_format($totalPosts) }}</span>
            </a>

            @foreach ($statuses as $status)
                <a href="{{ route('admin.comments-collection.index', ['status' => $status->value]) }}"
                   class="btn btn-sm {{ $activeStatus === $status->value ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $status->label() }}
                    <span class="badge text-bg-light ms-1">{{ number_format($statusCounts[$status->value] ?? 0) }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div class="card-heading">
            <div>
                <h2>Post collection status</h2>
                <small>{{ number_format($posts->total()) }} {{ \Illuminate\Support\Str::plural('post', $posts->total()) }}</small>
            </div>
            <small class="text-muted">Comments collection queue</small>
        </div>

        @if ($posts->isEmpty())
            <div class="empty-state">
                <i class="bi bi-chat-square-text" aria-hidden="true"></i>

                @if ($activeStatus !== '')
                    <h2 class="h5">No posts match this comments collection status.</h2>
                    <p class="mb-0">Choose another status or clear the current filter.</p>
                    <a href="{{ route('admin.comments-collection.index') }}" class="btn btn-sm btn-outline-secondary mt-3">
                        Clear filter
                    </a>
                @else
                    <h2 class="h5">No Reddit posts are available for comments collection.</h2>
                    <p class="mb-0">Import Reddit posts first; they will appear here with a pending collection status.</p>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Post</th>
                            <th scope="col">Subreddit</th>
                            <th scope="col" class="text-end">Original Comments</th>
                            <th scope="col" class="text-end">Collected</th>
                            <th scope="col">Status</th>
                            <th scope="col">Last Collection</th>
                            <th scope="col" class="text-end">Attempts</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($posts as $post)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.reddit-posts.show', $post) }}" class="post-row-title">
                                        {{ $post->title }}
                                    </a>
                                    <div class="post-row-meta small text-muted">
                                        t3_{{ $post->reddit_id }}
                                    </div>
                                </td>

                                <td class="small text-nowrap">
                                    @if ($post->subreddit)
                                        <a href="{{ route('admin.reddit-posts.index', ['subreddit_id' => $post->subreddit_id]) }}"
                                           class="text-decoration-none">
                                            r/{{ $post->subreddit->name }}
                                        </a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>

                                <td class="text-end small">{{ number_format($post->num_comments) }}</td>
                                <td class="text-end small">{{ number_format($post->comments_count) }}</td>

                                <td>
                                    <span data-collection-status-badge="{{ $post->getKey() }}">
                                        <x-comment-collection-badge :status="$post->comments_collection_status" />
                                    </span>
                                </td>

                                <td class="small text-muted text-nowrap" data-collection-last="{{ $post->getKey() }}">
                                    {{ $post->comments_collected_at?->format('d M Y, H:i') ?? '—' }}
                                </td>

                                <td class="text-end small" data-collection-attempts="{{ $post->getKey() }}">
                                    {{ number_format($post->comment_collection_attempts) }}
                                </td>

                                <td class="text-end">
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <a href="{{ route('admin.reddit-posts.show', $post) }}#comments"
                                           class="btn btn-sm btn-outline-secondary"
                                           title="View saved comments">
                                            <i class="bi bi-chat-dots" aria-hidden="true"></i>
                                            <span class="d-none d-xl-inline ms-1">Comments</span>
                                        </a>

                                        <x-manual-collect-comments-button
                                            :post="$post"
                                            :provider-configured="$providerConfigured"
                                        />

                                        @if ($post->comments_collection_error)
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#collectionErrorModal"
                                                    data-collection-error="{{ $post->comments_collection_error }}"
                                                    data-post-title="{{ $post->title }}"
                                                    title="View collection error">
                                                <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                                                <span class="d-none d-xl-inline ms-1">Error</span>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-body pt-0">
                <x-pagination :paginator="$posts" />
            </div>
        @endif
    </div>

    <div class="modal fade" id="collectionErrorModal" tabindex="-1" aria-labelledby="collectionErrorModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="collectionErrorModalLabel" data-collection-error-title>Collection error</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <pre class="mb-0 text-break" data-collection-error-text></pre>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
