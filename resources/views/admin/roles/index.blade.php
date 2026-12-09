<x-layouts.admin title="Roles">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Roles'],
    ]" />

    <x-page-header
        title="Roles"
        subtitle="Manage custom roles and review the protected system roles."
    >
        <x-slot:actions>
            @can('roles.manage')
                <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Create role
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-heading">
            <div>
                <h2>All roles</h2>
                <small>{{ number_format($roles->total()) }} {{ \Illuminate\Support\Str::plural('role', $roles->total()) }}</small>
            </div>

            <form method="GET" action="{{ route('admin.roles.index') }}" class="subreddit-filters" role="search">
                <div class="input-group input-group-sm subreddit-search">
                    <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search"
                           name="search"
                           value="{{ $search }}"
                           class="form-control"
                           placeholder="Search name or slug..."
                           aria-label="Search roles">
                </div>

                <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>

                @if ($search !== '')
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-sm btn-light">Reset</a>
                @endif
            </form>
        </div>

        @if ($roles->isEmpty())
            <div class="empty-state">
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                No roles match the current search.
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Role</th>
                            <th scope="col">Type</th>
                            <th scope="col">Permissions</th>
                            <th scope="col">Assigned users</th>
                            <th scope="col">Updated</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($roles as $role)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $role->name }}</div>
                                    <div class="small text-muted">{{ $role->slug }}</div>
                                    @if ($role->description)
                                        <div class="small text-muted mt-1">{{ $role->description }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if ($role->isSystemRole())
                                        <span class="badge rounded-pill badge-soft-warning">
                                            <i class="bi bi-lock-fill me-1" aria-hidden="true"></i> System
                                        </span>
                                    @else
                                        <span class="badge rounded-pill badge-soft-secondary">Custom</span>
                                    @endif
                                </td>
                                <td>{{ number_format($role->permissions_count) }}</td>
                                <td>{{ number_format($role->users_count) }}</td>
                                <td class="small text-muted text-nowrap">
                                    {{ $role->updated_at?->format('d M Y') ?? '—' }}
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end align-items-center gap-1 flex-wrap">
                                        <a href="{{ route('admin.roles.edit', $role) }}"
                                           class="btn btn-sm btn-outline-secondary">
                                            {{ ($modifiableRoles[$role->getKey()] ?? false) ? 'Edit' : 'View' }}
                                        </a>

                                        @if ($modifiableRoles[$role->getKey()] ?? false)
                                            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-danger"
                                                        data-confirm="Delete the {{ $role->name }} role? Administrators assigned to it will lose these permissions."
                                                        data-confirm-button="Delete role"
                                                        data-confirm-variant="danger">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-body pt-0">
                <x-pagination :paginator="$roles" />
            </div>
        @endif
    </div>
</x-layouts.admin>
