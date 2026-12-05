<x-layouts.auth title="Forgot password">
    <div class="auth-card">
        <a href="{{ url('/') }}" class="auth-brand">
            <span class="brand-mark"><i class="bi bi-radar" aria-hidden="true"></i></span>
            <span>{{ config('app.name') }}</span>
        </a>

        <h1 class="h4 fw-bold mb-1">Reset your password</h1>
        <p class="text-muted small mb-4">
            Enter your account email and we will send you a secure password reset link.
        </p>

        <x-alert :show-errors="false" />

        <form method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf

            <div class="mb-4">
                <label for="email" class="form-label fw-semibold small">Email address</label>
                <div class="input-group has-validation">
                    <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                    <input type="email"
                           class="form-control @error('email') is-invalid @enderror"
                           id="email"
                           name="email"
                           value="{{ old('email') }}"
                           placeholder="you@example.com"
                           required
                           autofocus
                           autocomplete="email">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" data-submit-once>
                <i class="bi bi-envelope-arrow-up me-1" aria-hidden="true"></i> Email reset link
            </button>
        </form>

        <p class="auth-footer-note">
            Remembered your password?
            <a href="{{ route('register', ['tab' => 'login']) }}" class="fw-semibold">Back to member sign in</a>
        </p>
    </div>
</x-layouts.auth>
