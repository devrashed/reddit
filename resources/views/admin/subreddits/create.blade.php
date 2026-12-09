<x-layouts.admin title="Add Community">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Communities', 'url' => route('admin.subreddits.index')],
        ['label' => 'Add Community'],
    ]" />

    <x-page-header
        title="Add Community"
        subtitle="Track a new community for discovery."
    />

    @include('admin.subreddits._form', ['subreddit' => null])
</x-layouts.admin>
