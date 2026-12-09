<x-layouts.admin :title="'Edit '.$administrator->name">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Administrators', 'url' => route('admin.administrators.index')],
        ['label' => $administrator->name, 'url' => route('admin.administrators.edit', $administrator)],
        ['label' => 'Edit'],
    ]" />

    <x-page-header
        :title="'Edit '.$administrator->name"
        subtitle="Update the administrator identity and role assignments."
    >
        <x-slot:actions>
            @if ($administrator->is_active)
                <span class="badge rounded-pill badge-soft-success">Active</span>
            @else
                <span class="badge rounded-pill badge-soft-danger">Deactivated</span>
            @endif
        </x-slot:actions>
    </x-page-header>

    @include('admin.administrators._form', [
        'administrator' => $administrator,
        'assignableRoles' => $assignableRoles,
    ])

    <div class="card mt-4">
        <div class="card-heading">
            <div>
                <h2>Account status</h2>
                <small>Deactivation takes effect on the administrator's next request.</small>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.administrators.status', $administrator) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_active" value="{{ $administrator->is_active ? 0 : 1 }}">

                <button type="submit"
                        class="btn {{ $administrator->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                        data-confirm="{{ $administrator->is_active
                            ? 'Deactivate this administrator? Their existing session will be revoked on the next request.'
                            : 'Activate this administrator? They will regain only their currently assigned roles.' }}"
                        data-confirm-button="{{ $administrator->is_active ? 'Deactivate administrator' : 'Activate administrator' }}"
                        data-confirm-variant="{{ $administrator->is_active ? 'danger' : 'success' }}">
                    {{ $administrator->is_active ? 'Deactivate administrator' : 'Activate administrator' }}
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
