@php
    $activeTab = old('auth_form') === 'login' || request('tab') === 'login' ? 'login' : 'signup';
@endphp

<x-layouts.public title="Member access">
    <section class="member-access-section">
        <div class="container">
            <div class="member-access-card">
                <a href="{{ url('/') }}" class="site-brand member-access-brand">
                    <span class="site-brand-mark"><i class="bi bi-radar" aria-hidden="true"></i></span>
                    <span>{{ config('app.name') }}</span>
                </a>

                <h1 class="h3 fw-bold mb-1">Member access</h1>
                <p class="text-muted small mb-4">Sign in to your member dashboard or create a new account.</p>

                <x-alert :show-errors="false" />

                <ul class="nav nav-pills member-tabs mb-4" id="memberAccessTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $activeTab === 'signup' ? 'active' : '' }}"
                                id="signup-tab"
                                data-bs-toggle="pill"
                                data-bs-target="#signup-pane"
                                type="button"
                                role="tab"
                                aria-controls="signup-pane"
                                aria-selected="{{ $activeTab === 'signup' ? 'true' : 'false' }}">
                            Sign Up
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link {{ $activeTab === 'login' ? 'active' : '' }}"
                                id="login-tab"
                                data-bs-toggle="pill"
                                data-bs-target="#login-pane"
                                type="button"
                                role="tab"
                                aria-controls="login-pane"
                                aria-selected="{{ $activeTab === 'login' ? 'true' : 'false' }}">
                            Login
                        </button>
                    </li>
                </ul>

                <div class="tab-content" data-active-tab="{{ $activeTab }}">
                    <div class="tab-pane fade {{ $activeTab === 'signup' ? 'show active' : '' }}"
                         id="signup-pane"
                         role="tabpanel"
                         aria-labelledby="signup-tab"
                         tabindex="0">
                        <h2 class="h5 fw-bold mb-1">Create your account</h2>
                        <p class="text-muted small mb-4">Register to request access to Unique Biz Idea.</p>

                        @if (! empty($package))
                            <div class="alert alert-light border small" data-selected-plan>
                                <strong>Selected plan:</strong> {{ $package->name }}
                                &middot; {{ $package->formattedPrice() }} {{ $package->billing_type->priceSuffix() }}
                                <div class="text-muted mt-1">
                                    After you create your account you will go straight to secure checkout.
                                    <a href="{{ route('home') }}#pricing">Change plan</a>
                                </div>
                            </div>
                        @endif

                        @error('plan')
                            <div class="alert alert-danger small" role="alert">
                                {{ $message }} <a href="{{ route('home') }}#pricing">View packages</a>
                            </div>
                        @enderror

                        <form method="POST" action="{{ route('register.store') }}" novalidate>
                            @csrf
                            <input type="hidden" name="auth_form" value="signup">
                            @if (! empty($package))
                                <input type="hidden" name="plan" value="{{ $package->slug }}">
                            @endif

                            <div class="mb-3">
                                <label for="signup_name" class="form-label fw-semibold small">Full name</label>
                                <div class="input-group has-validation">
                                    <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
                                    <input type="text"
                                           class="form-control @error('name') is-invalid @enderror"
                                           id="signup_name"
                                           name="name"
                                           value="{{ old('name') }}"
                                           placeholder="Your full name"
                                           required
                                           @if ($activeTab === 'signup') autofocus @endif
                                           autocomplete="name">
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="signup_email" class="form-label fw-semibold small">Email address</label>
                                <div class="input-group has-validation">
                                    <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                                    <input type="email"
                                           class="form-control @error('email') is-invalid @enderror"
                                           id="signup_email"
                                           name="email"
                                           value="{{ old('email') }}"
                                           placeholder="you@example.com"
                                           required
                                           autocomplete="email">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="signup_password" class="form-label fw-semibold small">Password</label>
                                <div class="input-group has-validation">
                                    <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                                    <input type="password"
                                           class="form-control @error('password') is-invalid @enderror"
                                           id="signup_password"
                                           name="password"
                                           placeholder="Create a password"
                                           required
                                           minlength="8"
                                           autocomplete="new-password">
                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-toggle-password
                                            data-target="#signup_password"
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
                                <label for="signup_password_confirmation" class="form-label fw-semibold small">Confirm password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
                                    <input type="password"
                                           class="form-control"
                                           id="signup_password_confirmation"
                                           name="password_confirmation"
                                           placeholder="Repeat your password"
                                           required
                                           minlength="8"
                                           autocomplete="new-password">
                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-toggle-password
                                            data-target="#signup_password_confirmation"
                                            aria-label="Show password confirmation">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" data-submit-once>
                                <i class="bi bi-person-plus me-1" aria-hidden="true"></i> Create account
                            </button>
                        </form>
                    </div>

                    <div class="tab-pane fade {{ $activeTab === 'login' ? 'show active' : '' }}"
                         id="login-pane"
                         role="tabpanel"
                         aria-labelledby="login-tab"
                         tabindex="0">
                        <h2 class="h5 fw-bold mb-1">Welcome back</h2>
                        <p class="text-muted small mb-4">Sign in to your Unique Biz Idea member dashboard.</p>

                        <form method="POST" action="{{ route('member.login.store') }}" novalidate>
                            @csrf
                            <input type="hidden" name="auth_form" value="login">

                            <div class="mb-3">
                                <label for="login_email" class="form-label fw-semibold small">Email address</label>
                                <div class="input-group has-validation">
                                    <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
                                    <input type="email"
                                           class="form-control @error('email') is-invalid @enderror"
                                           id="login_email"
                                           name="email"
                                           value="{{ old('email') }}"
                                           placeholder="you@example.com"
                                           required
                                           @if ($activeTab === 'login') autofocus @endif
                                           autocomplete="username">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <label for="login_password" class="form-label fw-semibold small">Password</label>
                                    <a href="{{ route('password.request') }}" class="small fw-semibold">Forgot password?</a>
                                </div>
                                <div class="input-group has-validation">
                                    <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                                    <input type="password"
                                           class="form-control @error('password') is-invalid @enderror"
                                           id="login_password"
                                           name="password"
                                           placeholder="Enter your password"
                                           required
                                           autocomplete="current-password">
                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-toggle-password
                                            data-target="#login_password"
                                            aria-label="Show password">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </button>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-check mb-4">
                                <input class="form-check-input" type="checkbox" name="remember" id="login_remember" @checked(old('remember'))>
                                <label class="form-check-label small" for="login_remember">Keep me signed in</label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" data-submit-once>
                                <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Sign in
                            </button>
                        </form>

                        @if (config('auth.email_verification') && old('email'))
                            <div class="mt-3 text-center">
                                <form method="POST" action="{{ route('verification.send') }}">
                                    @csrf
                                    <input type="hidden" name="email" value="{{ old('email') }}">
                                    <button type="submit" class="btn btn-link btn-sm p-0">
                                        Resend verification email
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
