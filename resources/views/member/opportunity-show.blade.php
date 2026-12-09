@php
    $redditUrl = $post->post_url
        ?: ($post->permalink ? 'https://www.reddit.com'.$post->permalink : null);
    $businessIdea = $analysis?->businessIdea;
    $painPoint = $analysis?->painPoint;
@endphp

<x-layouts.public :title="$post->title">
    <x-slot:sidebar>
        <x-member.nav :access="$access" />
    </x-slot:sidebar>

    <div class="member-page">
        <a href="{{ route('dashboard') }}" class="member-back-link">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Back to dashboard
        </a>

        <div class="member-page-heading">
            <div>
                <div class="section-label">Opportunity details</div>
                <h1 class="member-page-title">{{ $post->title }}</h1>
                <div class="opportunity-detail-meta">
                    <span>r/{{ $post->subreddit?->name }}</span>
                    <span aria-hidden="true">&middot;</span>
                    <span>u/{{ $post->author ?: '[deleted]' }}</span>
                    <span aria-hidden="true">&middot;</span>
                    <span>{{ number_format($post->score) }} score</span>
                    <span aria-hidden="true">&middot;</span>
                    <span>{{ number_format($post->num_comments) }} comments</span>
                    @if ($post->reddit_created_at)
                        <span aria-hidden="true">&middot;</span>
                        <span>{{ $post->reddit_created_at->format('d M Y, H:i') }}</span>
                    @endif
                </div>
            </div>

            @if ($redditUrl)
                <a href="{{ $redditUrl }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="btn btn-outline-secondary">
                    View original discussion <i class="bi bi-box-arrow-up-right ms-1" aria-hidden="true"></i>
                </a>
            @endif
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <section class="member-detail-card">
                    <h2>Community discussion</h2>
                    <div class="opportunity-body">
                        {!! nl2br(e(html_entity_decode(
                            $post->selftext ?: 'No self-text content was provided for this opportunity.',
                            ENT_QUOTES | ENT_HTML5,
                            'UTF-8'
                        ))) !!}
                    </div>
                </section>
            </div>

            <div class="col-lg-4">
                <section class="member-detail-card">
                    <h2>At a glance</h2>
                    <dl class="member-detail-list">
                        <div>
                            <dt>Community</dt>
                            <dd>r/{{ $post->subreddit?->name }}</dd>
                        </div>
                        <div>
                            <dt>Author</dt>
                            <dd>u/{{ $post->author ?: '[deleted]' }}</dd>
                        </div>
                        <div>
                            <dt>Engagement</dt>
                            <dd>{{ number_format($post->score) }} score · {{ number_format($post->num_comments) }} comments</dd>
                        </div>
                        <div>
                            <dt>Published</dt>
                            <dd>{{ $post->reddit_created_at?->format('d M Y, H:i') ?? 'Date unavailable' }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="member-detail-card mt-4">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h2 class="mb-0">AI opportunity insight</h2>
                        @if ($businessIdea)
                            <span class="badge text-bg-success">Ready</span>
                        @endif
                    </div>

                    @if ($businessIdea)
                        <div class="member-insight-block">
                            <span class="member-card-label">Product idea</span>
                            <h3>{{ $businessIdea->title }}</h3>
                            @if ($businessIdea->description)
                                <p>{{ $businessIdea->description }}</p>
                            @endif
                        </div>

                        @if ($painPoint)
                            <div class="member-insight-block">
                                <span class="member-card-label">Customer pain point</span>
                                <p class="fw-semibold">{{ $painPoint->title }}</p>
                                @if ($painPoint->description)
                                    <p class="text-muted">{{ $painPoint->description }}</p>
                                @endif
                            </div>
                        @endif

                        <dl class="member-detail-list mb-0">
                            @if ($businessIdea->product_type)
                                <div>
                                    <dt>Product type</dt>
                                    <dd>{{ $businessIdea->product_type }}</dd>
                                </div>
                            @endif
                            @if ($businessIdea->target_market)
                                <div>
                                    <dt>Target market</dt>
                                    <dd>{{ $businessIdea->target_market }}</dd>
                                </div>
                            @endif
                            @if ($businessIdea->proposed_solution)
                                <div>
                                    <dt>Proposed solution</dt>
                                    <dd>{{ $businessIdea->proposed_solution }}</dd>
                                </div>
                            @endif
                            @if (! empty($businessIdea->mvp_features))
                                <div>
                                    <dt>MVP features</dt>
                                    <dd>
                                        <ul class="member-bullet-list">
                                            @foreach ($businessIdea->mvp_features as $feature)
                                                <li>{{ $feature }}</li>
                                            @endforeach
                                        </ul>
                                    </dd>
                                </div>
                            @endif
                        </dl>
                    @else
                        <p class="text-muted mb-0">
                            AI opportunity insight is not available for this post yet. The research team will
                            publish the structured product idea when analysis is complete.
                        </p>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-layouts.public>
