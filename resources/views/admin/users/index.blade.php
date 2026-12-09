<x-layouts.admin title="Registered Users">
    <x-breadcrumb :items="[['label' => 'Overview', 'url' => route('admin.dashboard')], ['label' => 'Registered Users']]" />

    <x-page-header
        title="Registered users"
        subtitle="View every registered account and its latest subscription state."
    >
        <x-slot:actions>
            <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-credit-card-2-front me-1" aria-hidden="true"></i> Subscription records
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-heading">
            <div>
                <h2>All accounts</h2>
                <small>
                    {{ number_format($users->total()) }} shown ·
                    {{ number_format($totalUsers) }} total registered
                    {{ \Illuminate\Support\Str::plural('user', $totalUsers) }}
                </small>
            </div>

            <form method="GET" action="{{ route('admin.users.index') }}" class="subreddit-filters" role="search">
                <div class="input-group input-group-sm subreddit-search">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search"
                           name="search"
                           value="{{ $filters['search'] }}"
                           class="form-control"
                           placeholder="Search name or email..."
                           aria-label="Search users">
                </div>

                <select name="role" class="form-select form-select-sm" aria-label="Filter by account type">
                    <option value="">All accounts</option>
                    <option value="member" @selected($filters['role'] === 'member')>Members</option>
                    <option value="admin" @selected($filters['role'] === 'admin')>Administrators</option>
                </select>

                <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>

                @if ($filters['search'] !== '' || $filters['role'] !== '')
                    <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-light">Reset</a>
                @endif
            </form>
        </div>

        @if ($users->isEmpty())
            <div class="empty-state">
                <i class="bi bi-people" aria-hidden="true"></i>
                No registered users match the current filters.
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">User</th>
                            <th scope="col">Account</th>
                            <th scope="col">Email</th>
                            <th scope="col">Status</th>
                            <th scope="col">Latest package</th>
                            <th scope="col">Subscription</th>
                            <th scope="col">Registered</th>
                            <th scope="col" class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            @php($subscription = $user->latestSubscription)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $user->name }}</div>
                                    <div class="small text-muted">{{ $user->email }}</div>
                                </td>
                                <td>
                                    <span class="badge rounded-pill {{ $user->isAdministrator() ? 'badge-soft-info' : 'badge-soft-secondary' }}">
                                        {{ $user->isAdministrator() ? 'Administrator' : 'Member' }}
                                    </span>
                                </td>
                                <td>
                                    @if ($user->hasVerifiedEmail())
                                        <span class="badge rounded-pill badge-soft-success">Verified</span>
                                    @else
                                        <span class="badge rounded-pill badge-soft-warning">Unverified</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($user->is_active)
                                        <span class="badge rounded-pill badge-soft-success">Active</span>
                                    @else
                                        <span class="badge rounded-pill badge-soft-danger">Deactivated</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @if ($subscription?->package)
                                        <div class="fw-semibold">{{ $subscription->package->name }}</div>
                                        <div class="text-muted">{{ $subscription->package->formattedPrice() }}</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @if ($subscription)
                                        <span class="badge rounded-pill {{ $subscription->status->badgeClass() }}">
                                            {{ $subscription->status->label() }}
                                        </span>
                                        <div class="text-muted mt-1">
                                            @if ($subscription->starts_at)
                                                {{ $subscription->starts_at->format('d M Y') }}
                                                &ndash;
                                                {{ $subscription->expires_at ? $subscription->expires_at->format('d M Y') : 'Lifetime' }}
                                            @else
                                                Not activated
                                            @endif
                                        </div>
                                    @else
                                        <span class="badge rounded-pill badge-soft-secondary">No subscription</span>
                                    @endif
                                </td>
                                <td class="small text-muted text-nowrap">
                                    {{ $user->created_at?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end align-items-center gap-1 flex-wrap">
                                        @if (! $user->isAdministrator())
                                            @can('users.status')
                                                <form method="POST" action="{{ route('admin.users.status', $user) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_active" value="{{ $user->is_active ? 0 : 1 }}">

                                                <button type="submit"
                                                        class="btn btn-sm {{ $user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                        data-confirm="{{ $user->is_active
                                                            ? 'Deactivate this user account? The user will receive an email and will not be able to sign in.'
                                                            : 'Activate this user account? The user will receive an email and can sign in again.' }}"
                                                        data-confirm-button="{{ $user->is_active ? 'Deactivate account' : 'Activate account' }}"
                                                        data-confirm-variant="{{ $user->is_active ? 'danger' : 'success' }}">
                                                    <i class="bi {{ $user->is_active ? 'bi-person-slash' : 'bi-person-check' }} me-1"
                                                       aria-hidden="true"></i>
                                                    {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                                    </button>
                                                </form>
                                            @endcan
                                        @endif

                                        @can('subscriptions.view')
                                            <a href="{{ route('admin.subscriptions.index', ['search' => $user->email]) }}"
                                               class="btn btn-sm btn-outline-secondary">
                                                View subscriptions
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-body pt-0">
                <x-pagination :paginator="$users" />
            </div>
        @endif
    </div>
</x-layouts.admin>
