<x-layouts.admin title="Subscriptions">
    <x-breadcrumb :items="[['label' => 'Overview', 'url' => route('admin.dashboard')], ['label' => 'Subscriptions']]" />

    <x-page-header
        title="Subscriptions"
        subtitle="Review manual subscription requests and manage access."
    >
        <x-slot:actions>
            @can('subscriptions.expire')
                <form method="POST" action="{{ route('admin.subscriptions.expire') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary">
                        <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i> Expire overdue
                    </button>
                </form>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-heading">
            <div>
                <h2>Subscription records</h2>
                <small>
                    {{ number_format($subscriptions->total()) }}
                    {{ \Illuminate\Support\Str::plural('record', $subscriptions->total()) }}
                    @if ($pendingCount > 0)
                        · <span class="text-warning fw-semibold">{{ number_format($pendingCount) }} pending</span>
                    @endif
                </small>
            </div>

            <form method="GET" action="{{ route('admin.subscriptions.index') }}" class="subreddit-filters" role="search">
                <div class="input-group input-group-sm subreddit-search">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search"
                           name="search"
                           value="{{ $filters['search'] }}"
                           class="form-control"
                           placeholder="Search name or email..."
                           aria-label="Search subscription users">
                </div>

                <select name="status" class="form-select form-select-sm" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>

                @if ($filters['search'] !== '' || $filters['status'] !== '')
                    <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-sm btn-light">Reset</a>
                @endif
            </form>
        </div>

        @if ($subscriptions->isEmpty())
            <div class="empty-state">
                <i class="bi bi-credit-card-2-front" aria-hidden="true"></i>
                No subscription records match the current filters.
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">User</th>
                            <th scope="col">Package</th>
                            <th scope="col">Status</th>
                            <th scope="col">Requested</th>
                            <th scope="col">Access period</th>
                            <th scope="col">Activated by</th>
                            <th scope="col" class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($subscriptions as $subscription)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $subscription->user?->name ?? 'Deleted user' }}</div>
                                    <div class="small text-muted">{{ $subscription->user?->email }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $subscription->historicalPackageName() ?? 'Deleted package' }}
                                    </div>
                                    <div class="small text-muted">
                                        {{ $subscription->historicalPriceLabel() ?? '—' }}
                                        · {{ $subscription->historicalBillingLabel() ?? 'Billing unavailable' }}
                                    </div>
                                    @if ($subscription->hasPackageSnapshot())
                                        <span class="badge rounded-pill badge-soft-info">Snapshot</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge rounded-pill {{ $subscription->status->badgeClass() }}">
                                        {{ $subscription->status->label() }}
                                    </span>
                                </td>
                                <td class="small text-muted text-nowrap">
                                    {{ $subscription->created_at?->format('d M Y, H:i') ?? '—' }}
                                </td>
                                <td class="small text-muted text-nowrap">
                                    @if ($subscription->starts_at)
                                        <div>Start: {{ $subscription->starts_at->format('d M Y') }}</div>
                                        <div>
                                            End:
                                            {{ $subscription->expires_at ? $subscription->expires_at->format('d M Y') : 'Lifetime' }}
                                        </div>
                                    @else
                                        Not activated
                                    @endif
                                </td>
                                <td class="small text-muted">
                                    {{ $subscription->activatedBy?->name ?? '—' }}
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.subscriptions.show', $subscription) }}" class="btn btn-sm btn-outline-secondary">
                                        Review
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-body pt-0">
                <x-pagination :paginator="$subscriptions" />
            </div>
        @endif
    </div>
</x-layouts.admin>
