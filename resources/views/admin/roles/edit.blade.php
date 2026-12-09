<x-layouts.admin :title="'Edit '.$role->name">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Roles', 'url' => route('admin.roles.index')],
        ['label' => $role->name, 'url' => route('admin.roles.edit', $role)],
        ['label' => $role->isSystemRole() ? 'View' : 'Edit'],
    ]" />

    <x-page-header
        :title="$role->isSystemRole() ? $role->name : 'Edit '.$role->name"
        :subtitle="$role->isSystemRole()
            ? 'Protected system role. Read-only.'
            : 'Update the role details and permission assignments.'"
    >
        <x-slot:actions>
            @if ($role->isSystemRole())
                <span class="badge rounded-pill badge-soft-warning">
                    <i class="bi bi-lock-fill me-1" aria-hidden="true"></i> System role
                </span>
            @else
                <span class="badge rounded-pill badge-soft-secondary">Custom role</span>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('admin.roles._form', [
        'role' => $role,
        'isSystem' => $isSystem,
        'canModify' => $canModify,
        'permissionGroups' => $permissionGroups,
        'selectedPermissions' => $selectedPermissions,
        'assignablePermissions' => $assignablePermissions,
    ])
</x-layouts.admin>
