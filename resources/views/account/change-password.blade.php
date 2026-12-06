<x-layouts.public title="Change Password">
    <x-slot:sidebar>
        <x-member.nav :access="$access" />
    </x-slot:sidebar>

    <div class="member-page">
        <div class="member-page-heading">
            <div>
                <div class="section-label">Account</div>
                <h1 class="member-page-title">Change password</h1>
                <p class="member-page-subtitle">
                    Update the password for your member account. Use at least 8 characters and choose a
                    password you have not used before.
                </p>
            </div>
        </div>

        <x-alert />

        <div class="row g-4">
            <div class="col-lg-7">
                <section class="member-detail-card">
                    <h2>Account password</h2>
                    <p class="small text-muted mb-4">
                        Signed in as <strong>{{ $user->email }}</strong>
                    </p>

                    <form method="POST" action="{{ route('account.password.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="current_password" class="form-label fw-semibold small">Current password</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                                <input type="password"
                                       class="form-control @error('current_password') is-invalid @enderror"
                                       id="current_password"
                                       name="current_password"
                                       placeholder="Enter your current password"
                                       required
                                       autofocus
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
                            <label for="password" class="form-label fw-semibold small">New password</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
                                <input type="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       id="password"
                                       name="password"
                                       placeholder="Create a new password"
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
                            <label for="password_confirmation" class="form-label fw-semibold small">Confirm new password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
                                <input type="password"
                                       class="form-control"
                                       id="password_confirmation"
                                       name="password_confirmation"
                                       placeholder="Repeat your new password"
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
                            <button type="submit" class="btn btn-primary" data-submit-once>
                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Update password
                            </button>
                            <a href="{{ route('account.show') }}" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                        </div>
                    </form>
                </section>
            </div>

            <div class="col-lg-5">
                <section class="member-detail-card">
                    <h2>Password safety</h2>
                    <ul class="member-bullet-list mb-0">
                        <li>Use at least 8 characters, with at least one letter and one number.</li>
                        <li>Do not reuse a password from another website.</li>
                        <li>Do not share your password with anyone.</li>
                        <li>Changing your password keeps this session signed in and signs you out on your other devices.</li>
                    </ul>
                </section>
            </div>
        </div>
    </div>
</x-layouts.public>
