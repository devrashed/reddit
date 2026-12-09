<x-layouts.admin title="Subscription Packages">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Packages'],
    ]" />

    <x-page-header
        title="Subscription packages"
        subtitle="Manage package pricing, features, visibility, and display order."
    >
        <x-slot:actions>
            @can('packages.manage')
                <a href="{{ route('admin.packages.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Create package
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="card">
        <div class="card-heading">
            <div>
                <h2>Packages</h2>
                <small>
                    {{ number_format($packages->total()) }}
                    {{ \Illuminate\Support\Str::plural('package', $packages->total()) }}
                </small>
            </div>
        </div>

        @if ($packages->isEmpty())
            <div class="empty-state">
                <i class="bi bi-box-seam" aria-hidden="true"></i>
                <p class="mb-2">No subscription packages have been created yet.</p>
                @can('packages.manage')
                    <a href="{{ route('admin.packages.create') }}" class="btn btn-sm btn-primary">
                        Create the first package
                    </a>
                @endcan
            </div>
        @else
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Price</th>
                            <th scope="col">Billing</th>
                            <th scope="col">Duration</th>
                            <th scope="col">Features</th>
                            <th scope="col">Badge</th>
                            <th scope="col">Featured</th>
                            <th scope="col">Sort</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($packages as $package)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $package->name }}</div>
                                    <div class="small text-muted">{{ $package->slug }}</div>
                                </td>
                                <td class="text-nowrap">{{ $package->formattedPrice() }}</td>
                                <td class="text-nowrap">{{ $package->billingLabel() }}</td>
                                <td class="text-nowrap">
                                    {{ $package->duration_days ? $package->duration_days.' days' : 'Lifetime' }}
                                </td>
                                <td>{{ count($package->features ?? []) }}</td>
                                <td>
                                    @if ($package->badge)
                                        <span class="badge rounded-pill badge-soft-info">{{ $package->badge }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($package->is_featured)
                                        <span class="badge rounded-pill badge-soft-warning">Featured</span>
                                    @else
                                        <span class="text-muted">No</span>
                                    @endif
                                </td>
                                <td>{{ $package->sort_order }}</td>
                                <td>
                                    @if ($package->is_active)
                                        <span class="badge rounded-pill badge-soft-success">Active</span>
                                    @else
                                        <span class="badge rounded-pill badge-soft-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-flex justify-content-end align-items-center gap-1 flex-wrap">
                                        @can('packages.manage')
                                            <a href="{{ route('admin.packages.edit', $package) }}"
                                               class="btn btn-sm btn-outline-secondary">
                                                Edit
                                            </a>
                                        @endcan

                                        @can('packages.status')
                                            <form method="POST" action="{{ route('admin.packages.status', $package) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="is_active" value="{{ $package->is_active ? 0 : 1 }}">

                                                <button type="submit"
                                                        class="btn btn-sm {{ $package->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                        data-confirm="{{ $package->is_active
                                                            ? 'Deactivate this package? It will be hidden from new package selection, but existing subscriptions will remain valid.'
                                                            : 'Activate this package and make it available for new package selection?' }}"
                                                        data-confirm-button="{{ $package->is_active ? 'Deactivate package' : 'Activate package' }}"
                                                        data-confirm-variant="{{ $package->is_active ? 'danger' : 'success' }}">
                                                    {{ $package->is_active ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="card-body pt-0">
                <x-pagination :paginator="$packages" />
            </div>
        @endif
    </div>
</x-layouts.admin>
