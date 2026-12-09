@php
    $isEdit = $administrator !== null;
    $selectedRoles = old(
        'roles',
        $administrator?->roles->pluck('id')->all() ?? []
    );
    $selectedRoles = array_map('intval', is_array($selectedRoles) ? $selectedRoles : []);
@endphp

<form method="POST"
      action="{{ $isEdit ? route('admin.administrators.update', $administrator) : route('admin.administrators.store') }}"
      novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card">
                <div class="card-heading">
                    <div>
                        <h2>Account details</h2>
                        <small>Administrator identity and sign-in email.</small>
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
                               value="{{ old('name', $administrator?->name) }}"
                               class="form-control @error('name') is-invalid @enderror"
                               maxlength="255"
                               required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">
                            Email <span class="text-danger">*</span>
                        </label>
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email', $administrator?->email) }}"
                               class="form-control @error('email') is-invalid @enderror"
                               maxlength="255"
                               required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @unless ($isEdit)
                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold">
                                Password <span class="text-danger">*</span>
                            </label>
                            <input type="password"
                                   id="password"
                                   name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   autocomplete="new-password"
                                   required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">At least 8 characters with letters and numbers.</div>
                        </div>

                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label fw-semibold">
                                Confirm password <span class="text-danger">*</span>
                            </label>
                            <input type="password"
                                   id="password_confirmation"
                                   name="password_confirmation"
                                   class="form-control"
                                   autocomplete="new-password"
                                   required>
                        </div>

                        <div class="form-check">
                            <input class="form-check-input"
                                   type="checkbox"
                                   name="is_active"
                                   id="is_active"
                                   value="1"
                                   @checked(old('is_active', true))>
                            <label class="form-check-label" for="is_active">Account is active</label>
                        </div>
                    @else
                        <div class="alert alert-light border mb-0 small">
                            <div class="d-flex gap-2">
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                                <div>
                                    Passwords are not editable from this form. Use the account's existing
                                    password-recovery flow if a reset is needed.
                                </div>
                            </div>
                        </div>
                    @endunless
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <button type="submit" class="btn btn-primary" data-submit-once>
                    <i class="bi bi-check2 me-1" aria-hidden="true"></i>
                    {{ $isEdit ? 'Save changes' : 'Create administrator' }}
                </button>
                <a href="{{ route('admin.administrators.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card">
                <div class="card-heading">
                    <div>
                        <h2>Role assignment</h2>
                        <small>
                            Effective permissions are the union of all assigned roles.
                            @if (! auth()->user()->isSuperAdministrator())
                                System roles and roles with protected permissions require a Super Administrator.
                            @endif
                        </small>
                    </div>
                </div>

                <div class="card-body">
                    @if ($assignableRoles->isEmpty())
                        <div class="alert alert-warning mb-0" role="alert">
                            No roles are available for you to assign.
                        </div>
                    @else
                        <div class="row g-2">
                            @foreach ($assignableRoles as $role)
                                @php
                                    $checked = in_array($role->getKey(), $selectedRoles, true);
                                @endphp
                                <div class="col-md-6">
                                    <div class="form-check border rounded p-3 h-100">
                                        <input class="form-check-input"
                                               type="checkbox"
                                               name="roles[]"
                                               value="{{ $role->getKey() }}"
                                               id="role-{{ $role->getKey() }}"
                                               @checked($checked)>
                                        <label class="form-check-label small" for="role-{{ $role->getKey() }}">
                                            <span class="fw-semibold">{{ $role->name }}</span>
                                            <span class="d-block text-muted">{{ $role->slug }}</span>
                                            @if ($role->description)
                                                <span class="d-block text-muted">{{ $role->description }}</span>
                                            @endif
                                            @if ($role->isSystemRole())
                                                <span class="badge rounded-pill badge-soft-warning mt-1">
                                                    <i class="bi bi-lock-fill me-1" aria-hidden="true"></i> System role
                                                </span>
                                            @elseif ($role->permissions->pluck('slug')->intersect(config('rbac.protected_permissions', []))->isNotEmpty())
                                                <span class="badge rounded-pill badge-soft-warning mt-1">
                                                    <i class="bi bi-shield-lock me-1" aria-hidden="true"></i> Protected permissions
                                                </span>
                                            @endif
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @error('roles')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror
                    @error('roles.*')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
    </div>
</form>
