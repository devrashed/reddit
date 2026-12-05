<x-layouts.auth title="Choose a new password">
    <div class="auth-card">
        <a href="{{ url('/') }}" class="auth-brand">
            <span class="brand-mark"><i class="bi bi-radar" aria-hidden="true"></i></span>
            <span>{{ config('app.name') }}</span>
        </a>

        <h1 class="h4 fw-bold mb-1">Choose a new password</h1>
        <p class="text-muted small mb-4">Set a new password for your Opportunity Radar account.</p>

        <x-alert :show-errors="false" />

        <form method="POST" action="{{ route('password.store') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="mb-3">
                <label for="email" class="form-label fw-semibold small">Email address</label>
                <div class="input-group has-validation">
                    <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                    <input type="email"
                           class="form-control @error('email') is-invalid @enderror"
                           id="email"
                           name="email"
                           value="{{ old('email', $email) }}"
                           required
                           autocomplete="email">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label fw-semibold small">New password</label>
                <div class="input-group has-validation">
                    <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                    <input type="password"
                           class="form-control @error('password') is-invalid @enderror"
                           id="password"
                           name="password"
                           placeholder="Create a new password"
                           required
                           minlength="8"
                           autofocus
                           autocomplete="new-password">
                    <button type="button"
                            class="btn btn-outline-secondary"
                            data-toggle-password
                            data-target="#password"
                            aria-label="Show password">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="form-text">At least 8 characters with letters and numbers.</div>
            </div>

            <div class="mb-4">
                <label for="password_confirmation" class="form-label fw-semibold small">Confirm new password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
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

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" data-submit-once>
                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Reset password
            </button>
        </form>

        <p class="auth-footer-note">
            <a href="{{ route('register', ['tab' => 'login']) }}" class="fw-semibold">Back to member sign in</a>
        </p>
    </div>
</x-layouts.auth>
