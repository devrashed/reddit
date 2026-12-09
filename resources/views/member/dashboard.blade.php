@php
    $statusClasses = [
        'pending' => 'text-bg-warning',
        'active' => 'text-bg-success',
        'expired' => 'text-bg-secondary',
        'cancelled' => 'text-bg-secondary',
        'rejected' => 'text-bg-danger',
    ];

    $statusClass = $statusClasses[$access->status?->value] ?? 'text-bg-secondary';
@endphp

<x-layouts.public title="Dashboard">
    <x-slot:sidebar>
        <x-member.nav :access="$access" />
    </x-slot:sidebar>

    <div class="member-page">
        <div class="member-page-heading">
            <div>
                <div class="section-label">Dashboard</div>
                <h1 class="member-page-title">Product opportunities</h1>
                <p class="member-page-subtitle">
                    Welcome back, {{ $user->name }}. Discover validated pain points and product ideas from
                    real community discussions.
                </p>
            </div>

            @if ($access->hasAccess && $opportunities && $opportunities->total() > 0)
                <div class="member-page-meta">
                    <span class="member-result-count">
                        {{ number_format($opportunities->total()) }}
                        {{ \Illuminate\Support\Str::plural('opportunity', $opportunities->total()) }}
                    </span>
                </div>
            @endif
        </div>

        <x-alert />

        @if ($access->hasAccess)
            @if ($opportunities && $opportunities->isNotEmpty())
                <section class="opportunity-feed" aria-label="Product opportunities">
                    @foreach ($opportunities as $post)
                        @php
                            $quote = \Illuminate\Support\Str::limit(
                                html_entity_decode(
                                    strip_tags($post->selftext ?: 'Open this opportunity to read the full community discussion.'),
                                    ENT_QUOTES | ENT_HTML5,
                                    'UTF-8'
                                ),
                                210
                            );
                        @endphp

                        <article class="opportunity-item">
                            <a href="{{ route('member.opportunities.show', $post) }}" class="opportunity-title">
                                {{ $post->title }}
                            </a>

                            <p class="opportunity-quote">
                                &ldquo;{{ $quote }}&rdquo;
                            </p>
                        </article>
                    @endforeach
                </section>

                <div class="member-pagination">
                    {{ $opportunities->links() }}
                </div>
            @else
                <div class="member-empty-state">
                    <i class="bi bi-inbox" aria-hidden="true"></i>
                    <h2>No product opportunities yet</h2>
                    <p>Qualified opportunities will appear here as the research team publishes them.</p>
                </div>
            @endif
        @else
            <section class="member-status-card">
                <div class="member-status-card-head">
                    <span class="member-status-icon">
                        <i class="bi {{ $access->isPending() ? 'bi-hourglass-split' : ($access->isExpired() ? 'bi-exclamation-octagon' : 'bi-info-circle') }}"
                           aria-hidden="true"></i>
                    </span>

                    <div>
                        @if ($access->status)
                            <span class="badge {{ $statusClass }}">{{ $access->statusLabel() }}</span>
                        @endif

                        <h2>
                            @if ($access->message)
                                {{ $access->message }}
                            @else
                                You do not have a subscription yet.
                            @endif
                        </h2>

                        @if ($access->display && $access->package)
                            <p class="mb-0">
                                Package:
                                <strong>{{ $access->display?->historicalPackageName() ?? $access->package?->name }}</strong>
                                @if ($access->upcoming?->starts_at)
                                    · starts {{ $access->upcoming->starts_at->format('d M Y') }}
                                @endif
                            </p>
                        @else
                            <p class="mb-0">
                                Choose an available subscription package to request access to the opportunity dashboard.
                            </p>
                        @endif
                    </div>
                </div>

                <div class="member-status-actions">
                    <a href="{{ route('account.show') }}" class="btn btn-primary">
                        {{ $access->canRequestNew ? 'Choose a subscription' : 'View account status' }}
                    </a>
                    <a href="{{ route('billing') }}" class="btn btn-outline-secondary">
                        View billing
                    </a>
                </div>
            </section>
        @endif
    </div>
</x-layouts.public>
