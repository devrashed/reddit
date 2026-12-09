@php
    $isEdit = $role !== null;
    $isSystem = $isSystem ?? false;
    $canModify = $canModify ?? true;
    $selectedPermissions = is_array($selectedPermissions) ? $selectedPermissions : [];
@endphp

<form method="POST"
      action="{{ $isEdit ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
      novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    @if ($isSystem)
        <div class="alert alert-warning admin-alert d-flex gap-2" role="alert">
            <i class="bi bi-lock-fill" aria-hidden="true"></i>
            <div>
                <strong>Protected system role.</strong>
                This role is read-only. Its slug, system flag, and permission assignments cannot be changed.
            </div>
        </div>
    @endif

    @if ($isEdit && ! $canModify && ! $isSystem)
        <div class="alert alert-warning admin-alert d-flex gap-2" role="alert">
            <i class="bi bi-shield-exclamation" aria-hidden="true"></i>
            <div>
                <strong>Read-only role.</strong>
                This role contains protected permissions and can only be changed by a Super Administrator.
            </div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-heading">
                    <div>
                        <h2>Role details</h2>
                        <small>Name, slug, and description shown to administrators.</small>
                    </div>
                </div>

                <div class="card-body">
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">
                            Name <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="name"
                               name="name"
                               value="{{ old('name', $role?->name) }}"
                               class="form-control @error('name') is-invalid @enderror"
                               maxlength="255"
                               placeholder="Research Analyst"
                               @disabled(! $canModify)
                               required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="slug" class="form-label fw-semibold">
                            Slug <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               id="slug"
                               name="slug"
                               value="{{ old('slug', $role?->slug) }}"
                               class="form-control @error('slug') is-invalid @enderror"
                               maxlength="255"
                               placeholder="research-analyst"
                               @disabled(! $canModify)
                               required>
                        @error('slug')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            Lowercase letters, numbers, and hyphens. Generated from the name when left blank.
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="description" class="form-label fw-semibold">
                            Description <span class="text-muted fw-normal">(optional)</span>
                        </label>
                        <textarea id="description"
                                  name="description"
                                  rows="4"
                                  maxlength="2000"
                                  class="form-control @error('description') is-invalid @enderror"
                                  placeholder="What this role is intended for."
                                  @disabled(! $canModify)>{{ old('description', $role?->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            @if ($canModify)
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button type="submit" class="btn btn-primary" data-submit-once>
                        <i class="bi bi-check2 me-1" aria-hidden="true"></i>
                        {{ $isEdit ? 'Save changes' : 'Create role' }}
                    </button>
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-light">Cancel</a>
                </div>
            @else
                <div class="mt-3">
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-light">Back to roles</a>
                </div>
            @endif
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-heading">
                    <div>
                        <h2>Permissions</h2>
                        <small>
                            Select the capabilities granted by this role.
                            @if (! auth()->user()->isSuperAdministrator())
                                Protected permissions require a Super Administrator.
                            @endif
                        </small>
                    </div>
                </div>

                <div class="card-body">
                    @foreach ($permissionGroups as $module => $permissions)
                        <div class="mb-4">
                            <h3 class="h6 fw-semibold mb-2">{{ $module }}</h3>

                            <div class="row g-2">
                                @foreach ($permissions as $permission)
                                    @php
                                        $assignable = in_array($permission['slug'], $assignablePermissions, true);
                                        $checked = in_array($permission['slug'], $selectedPermissions, true);
                                        $disabled = ! $canModify || ! $assignable;
                                    @endphp

                                    <div class="col-md-6">
                                        <div class="form-check border rounded p-3 h-100 {{ $disabled ? 'bg-light' : '' }}">
                                            <input class="form-check-input"
                                                   type="checkbox"
                                                   name="permissions[]"
                                                   value="{{ $permission['slug'] }}"
                                                   id="permission-{{ str_replace('.', '-', $permission['slug']) }}"
                                                   @checked($checked)
                                                   @disabled($disabled)>
                                            <label class="form-check-label small"
                                                   for="permission-{{ str_replace('.', '-', $permission['slug']) }}">
                                                <span class="fw-semibold">{{ $permission['name'] }}</span>
                                                <span class="d-block text-muted">{{ $permission['slug'] }}</span>
                                                @if ($permission['description'])
                                                    <span class="d-block text-muted">{{ $permission['description'] }}</span>
                                                @endif
                                                @if ($permission['protected'])
                                                    <span class="badge rounded-pill badge-soft-warning mt-1">
                                                        <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                                                        Super Administrator only
                                                    </span>
                                                @endif
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    @error('permissions')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                    @error('permissions.*')
                        <div class="text-danger small">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
    </div>
</form>
