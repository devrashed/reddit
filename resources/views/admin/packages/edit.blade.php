<x-layouts.admin :title="'Edit '.$package->name">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Packages', 'url' => route('admin.packages.index')],
        ['label' => $package->name, 'url' => route('admin.packages.edit', $package)],
        ['label' => 'Edit'],
    ]" />

    <x-page-header
        :title="'Edit '.$package->name"
        subtitle="Update package details, features, and visibility."
    >
        <x-slot:actions>
            @if ($package->is_active)
                <span class="badge rounded-pill badge-soft-success">Active</span>
            @else
                <span class="badge rounded-pill badge-soft-secondary">Inactive</span>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('admin.packages._form', [
        'package' => $package,
        'billingLocked' => $billingLocked,
    ])
</x-layouts.admin>
