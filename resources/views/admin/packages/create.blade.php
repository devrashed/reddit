<x-layouts.admin title="Create Subscription Package">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Packages', 'url' => route('admin.packages.index')],
        ['label' => 'Create'],
    ]" />

    <x-page-header
        title="Create subscription package"
        subtitle="Add a new package that members can request."
    />

    @include('admin.packages._form', ['package' => null, 'billingLocked' => false])
</x-layouts.admin>
