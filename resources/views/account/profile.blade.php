<x-layouts.public title="Profile">
    <x-slot:sidebar>
        <x-member.nav :access="$access" />
    </x-slot:sidebar>

    <div class="member-page">
        <div class="member-page-heading">
            <div>
                <div class="section-label">Account</div>
                <h1 class="member-page-title">Profile</h1>
                <p class="member-page-subtitle">Update your name and the email address used to sign in.</p>
            </div>
        </div>

        <x-alert />

        <div class="row g-4">
            <div class="col-lg-6">
                <section class="member-detail-card">
                    <h2>Name</h2>
                    <form method="POST" action="{{ route('account.profile.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold small">Full name</label>
                            <input type="text"
                                   class="form-control @error('name') is-invalid @enderror"
                                   id="name"
                                   name="name"
                                   value="{{ old('name', $user->name) }}"
                                   required
                                   maxlength="255"
                                   autocomplete="name">
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary" data-submit-once>
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Save name
                        </button>
                    </form>
                </section>
            </div>

            <div class="col-lg-6">
                <section class="member-detail-card">
                    <h2>Email address</h2>
                    <p class="mb-1">
                        <strong>{{ $user->email }}</strong>
                        @if ($user->hasVerifiedEmail())
                            <span class="badge text-bg-success ms-1">Verified</span>
                        @else
                            <span class="badge text-bg-warning ms-1">Not verified</span>
                        @endif
                    </p>

                    @unless ($user->hasVerifiedEmail())
                        <div class="alert alert-warning mt-3 mb-3">
                            <i class="bi bi-envelope-exclamation me-1" aria-hidden="true"></i>
                            This email address is not verified.
                            @if (config('auth.email_verification'))
                                You must verify it to use the member area.
                            @else
                                Verifying it helps keep your account secure.
                            @endif
                            <form method="POST" action="{{ route('verification.send') }}" class="mt-2">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-warning fw-semibold" data-submit-once>
                                    Resend verification email
                                </button>
                            </form>
                        </div>
                    @endunless

                    @if ($user->pending_email)
                        <div class="alert alert-info mt-3 mb-3">
                            <i class="bi bi-hourglass-split me-1" aria-hidden="true"></i>
                            Verification pending for <strong>{{ $user->pending_email }}</strong>.
                            Open the link we emailed to that address. Until then, you keep signing in with
                            <strong>{{ $user->email }}</strong>.
                            <form method="POST" action="{{ route('account.email.resend') }}" class="mt-2">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-primary" data-submit-once>
                                    Resend link to new address
                                </button>
                            </form>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('account.email.request') }}" class="mt-3" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="new_email" class="form-label fw-semibold small">New email address</label>
                            <input type="email"
                                   class="form-control @error('new_email') is-invalid @enderror"
                                   id="new_email"
                                   name="new_email"
                                   value="{{ old('new_email') }}"
                                   required
                                   maxlength="255"
                                   autocomplete="email">
                            @error('new_email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="email_current_password" class="form-label fw-semibold small">Current password</label>
                            <input type="password"
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   id="email_current_password"
                                   name="current_password"
                                   required
                                   autocomplete="current-password">
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Your email changes only after you confirm the new address.</div>
                        </div>

                        <button type="submit" class="btn btn-primary" data-submit-once>
                            <i class="bi bi-envelope-check me-1" aria-hidden="true"></i> Change email
                        </button>
                    </form>
                </section>
            </div>
        </div>
    </div>
</x-layouts.public>
