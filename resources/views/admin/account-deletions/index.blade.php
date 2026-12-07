<x-layouts.admin title="Account Deletion Requests">
    <x-breadcrumb :items="[['label' => 'Overview', 'url' => route('admin.dashboard')], ['label' => 'Deletion requests']]" />

    <x-page-header title="Account deletion requests" subtitle="Members who asked to have their account deleted." />

    <div class="card">
        <div class="card-heading">
            <div>
                <h2>Requests</h2>
                <small>
                    {{ number_format($requests->total()) }} {{ \Illuminate\Support\Str::plural('request', $requests->total()) }}
                    @if ($pendingCount > 0)
                        · <span class="text-warning fw-semibold">{{ number_format($pendingCount) }} pending</span>
                    @endif
                </small>
            </div>

            <form method="GET" action="{{ route('admin.account-deletions.index') }}" class="subreddit-filters" role="search">
                <div class="input-group input-group-sm subreddit-search">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search" name="search" value="{{ $search }}" class="form-control"
                           placeholder="Search name or email..." aria-label="Search members">
                </div>
                <select name="status" class="form-select form-select-sm" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $item)
                        <option value="{{ $item->value }}" @selected($status === $item->value)>{{ $item->label() }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
                @if ($status !== '' || $search !== '')
                    <a href="{{ route('admin.account-deletions.index') }}" class="btn btn-sm btn-light">Reset</a>
                @endif
            </form>
        </div>

        @if ($requests->isEmpty())
            <div class="empty-state">
                <i class="bi bi-person-x" aria-hidden="true"></i>
                No deletion requests match the current filter.
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Member</th>
                            <th scope="col">Status</th>
                            <th scope="col">Requested</th>
                            <th scope="col">Decision</th>
                            <th scope="col" class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($requests as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->user?->name ?? 'Deleted user' }}</div>
                                    <div class="small text-muted">{{ $item->user?->email }}</div>
                                </td>
                                <td>
                                    <span class="badge rounded-pill {{ $item->status->badgeClass() }}">{{ $item->status->label() }}</span>
                                </td>
                                <td class="small text-muted text-nowrap">{{ $item->created_at->format('d M Y, H:i') }}</td>
                                <td class="small text-muted">
                                    @if ($item->reviewed_at)
                                        {{ $item->reviewed_at->format('d M Y, H:i') }}<br>by {{ $item->reviewer?->name ?? 'a removed admin' }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.account-deletions.show', $item) }}" class="btn btn-sm btn-outline-secondary">Review</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-body pt-0">
                <x-pagination :paginator="$requests" />
            </div>
        @endif
    </div>
</x-layouts.admin>
