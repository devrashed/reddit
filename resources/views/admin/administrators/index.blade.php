<x-layouts.admin title="Administrators">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Administrators'],
    ]" />

    <x-page-header
        title="Administrators"
        subtitle="Create administrator accounts and assign their roles."
    >
        <x-slot:actions>
            @can('admins.manage')
                <a href="{{ route('admin.administrators.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Create administrator
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-heading">
            <div>
                <h2>All administrators</h2>
                <small>{{ number_format($administrators->total()) }} {{ \Illuminate\Support\Str::plural('administrator', $administrators->total()) }}</small>
            </div>

            <form method="GET" action="{{ route('admin.administrators.index') }}" class="subreddit-filters" role="search">
                <div class="input-group input-group-sm subreddit-search">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search"
                           name="search"
                           value="{{ $search }}"
                           class="form-control"
                           placeholder="Search name or email..."
                           aria-label="Search administrators">
                </div>

                <select name="status" class="form-select form-select-sm" aria-label="Filter by status">
                    <option value="">All statuses</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Deactivated</option>
                </select>

                <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>

                @if ($search !== '' || $status !== '')
                    <a href="{{ route('admin.administrators.index') }}" class="btn btn-sm btn-light">Reset</a>
                @endif
            </form>
        </div>

        @if ($administrators->isEmpty())
            <div class="empty-state">
                <i class="bi bi-person-badge" aria-hidden="true"></i>
                No administrator accounts match the current filters.
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Administrator</th>
                            <th scope="col">Status</th>
                            <th scope="col">Roles</th>
                            <th scope="col">Effective permissions</th>
                            <th scope="col">Created</th>
                            <th scope="col">Updated</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($administrators as $administrator)
                            @php
                                $isSuper = $administrator->roles->contains(fn ($role) => $role->isSuperAdmin());
                                $isSystem = $administrator->roles->contains(fn ($role) => $role->isSystemRole());
                                $canManage = $manageable[$administrator->getKey()] ?? false;
                                $permissionCount = $isSuper
                                    ? count(config('rbac.permissions', []))
                                    : $administrator->roles
                                        ->flatMap(fn ($role) => $role->permissions->pluck('slug'))
                                        ->unique()
                                        ->count();
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $administrator->name }}</div>
                                    <div class="small text-muted">{{ $administrator->email }}</div>
                                </td>
                                <td>
                                    @if ($administrator->is_active)
                                        <span class="badge rounded-pill badge-soft-success">Active</span>
                                    @else
                                        <span class="badge rounded-pill badge-soft-danger">Deactivated</span>
                                    @endif
                                    @if ($isSuper)
                                        <span class="badge rounded-pill badge-soft-warning d-block mt-1">
                                            <i class="bi bi-shield-fill-check me-1" aria-hidden="true"></i> Super Administrator
                                        </span>
                                    @elseif ($isSystem)
                                        <span class="badge rounded-pill badge-soft-info d-block mt-1">System Administrator</span>
                                    @else
                                        <span class="badge rounded-pill badge-soft-secondary d-block mt-1">Custom role</span>
                                    @endif
                                </td>
                                <td class="small">
                                    @forelse ($administrator->roles as $role)
                                        <span class="badge rounded-pill {{ $role->isSystemRole() ? 'badge-soft-info' : 'badge-soft-secondary' }} mb-1">
                                            {{ $role->name }}
                                        </span>
                                    @empty
                                        <span class="text-muted">No roles</span>
                                    @endforelse
                                </td>
                                <td>{{ number_format($permissionCount) }}</td>
                                <td class="small text-muted text-nowrap">
                                    {{ $administrator->created_at?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="small text-muted text-nowrap">
                                    {{ $administrator->updated_at?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end align-items-center gap-1 flex-wrap">
                                        @if ($canManage)
                                            <a href="{{ route('admin.administrators.edit', $administrator) }}"
                                               class="btn btn-sm btn-outline-secondary">
                                                Edit
                                            </a>

                                            <form method="POST" action="{{ route('admin.administrators.status', $administrator) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_active" value="{{ $administrator->is_active ? 0 : 1 }}">

                                                <button type="submit"
                                                        class="btn btn-sm {{ $administrator->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                        data-confirm="{{ $administrator->is_active
                                                            ? 'Deactivate this administrator? Their existing session will be revoked on the next request.'
                                                            : 'Activate this administrator? They will regain only their currently assigned roles.' }}"
                                                        data-confirm-button="{{ $administrator->is_active ? 'Deactivate administrator' : 'Activate administrator' }}"
                                                        data-confirm-variant="{{ $administrator->is_active ? 'danger' : 'success' }}">
                                                    {{ $administrator->is_active ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge rounded-pill badge-soft-warning">
                                                <i class="bi bi-lock-fill me-1" aria-hidden="true"></i> Protected
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-body pt-0">
                <x-pagination :paginator="$administrators" />
            </div>
        @endif
    </div>
</x-layouts.admin>
