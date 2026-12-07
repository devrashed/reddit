<x-layouts.admin title="Change Password">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Change Password'],
    ]" />

    <x-page-header
        title="Change Password"
        subtitle="Update the password for your administrator account."
    />

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-heading">
                    <div>
                        <h2>Account password</h2>
                        <small>{{ $user?->usertype ?? 'User' }} · {{ $user?->email }}</small>
                    </div>
                </div>

                <div class="card-body">
                    <form method="POST" action="{{ route('admin.change-password.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_password" class="form-label fw-semibold">Current Password</label>
                            <div class="input-group has-validation">
                                <input type="password"
                                       id="current_password"
                                       name="current_password"
                                       class="form-control @error('current_password') is-invalid @enderror"
                                       required
                                       autocomplete="current-password">
                                <button type="button"
                                        class="btn btn-outline-secondary"
                                        data-toggle-password
                                        data-target="#current_password"
                                        aria-label="Show current password">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                                @error('current_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold">New Password</label>
                            <div class="input-group has-validation">
                                <input type="password"
                                       id="password"
                                       name="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       required
                                       minlength="8"
                                       autocomplete="new-password">
                                <button type="button"
                                        class="btn btn-outline-secondary"
                                        data-toggle-password
                                        data-target="#password"
                                        aria-label="Show new password">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="form-text">At least 8 characters, with a letter and a number.</div>
                        </div>

                        <div class="mb-4">
                            <label for="password_confirmation" class="form-label fw-semibold">Confirm New Password</label>
                            <div class="input-group">
                                <input type="password"
                                       id="password_confirmation"
                                       name="password_confirmation"
                                       class="form-control"
                                       required
                                       minlength="8"
                                       autocomplete="new-password">
                                <button type="button"
                                        class="btn btn-outline-secondary"
                                        data-toggle-password
                                        data-target="#password_confirmation"
                                        aria-label="Show password confirmation">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check2 me-1" aria-hidden="true"></i> Update password
                            </button>
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-light">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
