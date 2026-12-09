<x-layouts.admin title="Create Administrator">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Administrators', 'url' => route('admin.administrators.index')],
        ['label' => 'Create'],
    ]" />

    <x-page-header
        title="Create administrator"
        subtitle="Create a dedicated administrator account and assign eligible roles."
    />

    @include('admin.administrators._form', [
        'administrator' => null,
        'assignableRoles' => $assignableRoles,
    ])
</x-layouts.admin>
