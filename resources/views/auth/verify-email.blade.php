<x-layouts.auth title="Verify your email">
    <div class="auth-card">
        <a href="{{ url('/') }}" class="auth-brand">
            <span class="brand-mark"><i class="bi bi-radar" aria-hidden="true"></i></span>
            <span>{{ config('app.name') }}</span>
        </a>

        <x-alert :show-errors="false" />

        <h1 class="h4 fw-bold mb-1">Verify your email address</h1>
        <p class="text-muted small mb-4">
            We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Open the link in that
            email to verify your account.
        </p>

        <form method="POST" action="{{ route('verification.send') }}" class="mb-3">
            @csrf
            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" data-submit-once>
                <i class="bi bi-envelope-arrow-up me-1" aria-hidden="true"></i> Resend verification email
            </button>
        </form>

        <p class="small mb-3"><a href="{{ route('billing') }}" class="fw-semibold">Go to Billing &amp; checkout status</a></p>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            @if (config('auth.email_verification'))
                <a href="{{ route('account.profile.edit') }}" class="small fw-semibold">Update your email address</a>
            @else
                <a href="{{ route('dashboard') }}" class="small fw-semibold">Continue to your dashboard</a>
            @endif

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-link btn-sm p-0 text-muted">Sign out</button>
            </form>
        </div>
    </div>
</x-layouts.auth>
