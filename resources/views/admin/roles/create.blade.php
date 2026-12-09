<x-layouts.admin title="Create Role">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Roles', 'url' => route('admin.roles.index')],
        ['label' => 'Create'],
    ]" />

    <x-page-header
        title="Create role"
        subtitle="Create a custom role and choose its permissions."
    />

    @include('admin.roles._form', [
        'role' => null,
        'isSystem' => false,
        'canModify' => true,
        'permissionGroups' => $permissionGroups,
        'selectedPermissions' => $selectedPermissions,
        'assignablePermissions' => $assignablePermissions,
    ])
</x-layouts.admin>
