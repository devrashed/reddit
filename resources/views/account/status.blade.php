@php
    $statusClasses = [
        'pending' => 'text-bg-warning',
        'active' => 'text-bg-success',
        'expired' => 'text-bg-secondary',
        'cancelled' => 'text-bg-secondary',
        'rejected' => 'text-bg-danger',
    ];

    $currentName = $access->current?->historicalPackageName() ?? $access->current?->package?->name;
    $upcomingName = $access->upcoming?->historicalPackageName() ?? $access->upcoming?->package?->name;
    $pendingName = $access->pending?->historicalPackageName() ?? $access->pending?->package?->name;
    $displayName = $access->display?->historicalPackageName() ?? $access->display?->package?->name;
@endphp

<x-layouts.public title="My Account">
    <x-slot:sidebar>
        <x-member.nav :access="$access" />
    </x-slot:sidebar>

    <div class="member-page">
            <div class="section-label">Account</div>
            <h1 class="member-page-title">Account status</h1>
            <p class="member-page-subtitle mb-4">
                Welcome back, {{ $user->name }}. Review your account details, subscription status, and
                available packages.
            </p>

            <x-alert />

            @if (! $user->hasVerifiedEmail())
                <div class="alert alert-warning d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
                    <div>
                        <i class="bi bi-envelope-exclamation me-1" aria-hidden="true"></i>
                        Your email address is not verified yet. Verify it to keep your account secure.
                    </div>
                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-warning fw-semibold">
                            Resend verification email
                        </button>
                    </form>
                </div>
            @endif

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="account-panel h-100">
                        <h2>Profile</h2>
                        <dl class="account-meta mb-0">
                            <div>
                                <dt>Full name</dt>
                                <dd>{{ $user->name }}</dd>
                            </div>
                            <div>
                                <dt>Email address</dt>
                                <dd>
                                    {{ $user->email }}
                                    @if ($user->hasVerifiedEmail())
                                        <span class="badge badge-soft-success ms-1">Verified</span>
                                    @else
                                        <span class="badge bg-warning text-dark ms-1">Unverified</span>
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt>Account type</dt>
                                <dd>{{ $user->usertype }}</dd>
                            </div>
                            <div>
                                <dt>Subscription</dt>
                                <dd>
                                    @if ($user->isAdministrator())
                                        <span class="badge badge-soft-info">Administrator access</span>
                                    @elseif ($access->current)
                                        <span class="badge {{ $statusClasses[$access->current->status->value] }}">
                                            {{ $access->current->status->label() }}
                                        </span>
                                        {{ $currentName }}
                                    @elseif ($access->upcoming)
                                        <span class="badge text-bg-info">Scheduled</span>
                                        {{ $upcomingName }}
                                    @elseif ($access->pending)
                                        <span class="badge {{ $statusClasses[$access->pending->status->value] }}">
                                            {{ $access->pending->status->label() }}
                                        </span>
                                        {{ $pendingName }} request
                                    @elseif ($access->status && $access->display)
                                        <span class="badge {{ $statusClasses[$access->status->value] ?? 'text-bg-secondary' }}">
                                            {{ $access->statusLabel() }}
                                        </span>
                                        {{ $displayName }}
                                    @else
                                        <span class="badge text-bg-secondary">No active subscription</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>

                        <div class="mt-3">
                            <a href="{{ route('account.password.edit') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-key me-1" aria-hidden="true"></i> Change password
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="account-panel h-100">
                        <h2>Access</h2>

                        @if ($user->isAdministrator())
                            <p class="mb-3">
                                Your administrator account can manage communities, imported posts, AI analysis,
                                subscriptions, and application settings.
                            </p>
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-primary w-100">
                                <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i> Open admin dashboard
                            </a>
                        @elseif ($access->current)
                            <p class="mb-2">
                                Your <strong>{{ $currentName }}</strong> subscription is
                                active.
                            </p>
                            <p class="small text-muted mb-3">
                                @if ($access->current->expires_at)
                                    Access runs until
                                    {{ $access->current->expires_at->format('d M Y, H:i') }}.
                                @else
                                    This package includes lifetime access with no expiration date.
                                @endif
                            </p>
                            <a href="{{ route('dashboard') }}" class="btn btn-primary w-100">
                                <i class="bi bi-grid-1x2 me-1" aria-hidden="true"></i> Explore opportunities
                            </a>
                            @if ($access->current->admin_note)
                                <div class="small text-muted mt-3">
                                    <strong>Admin note:</strong> {{ $access->current->admin_note }}
                                </div>
                            @endif
                        @elseif ($access->upcoming)
                            <p class="mb-2">
                                Your <strong>{{ $upcomingName }}</strong> subscription is
                                scheduled.
                            </p>
                            <p class="small text-muted mb-3">
                                Access begins on
                                {{ $access->upcoming->starts_at?->format('d M Y, H:i') }}.
                                No payment is processed automatically.
                            </p>
                            @if ($access->upcoming->admin_note)
                                <div class="small text-muted mt-3">
                                    <strong>Admin note:</strong> {{ $access->upcoming->admin_note }}
                                </div>
                            @endif
                        @elseif ($access->pending)
                            <p class="mb-2">
                                Your request for the
                                <strong>{{ $pendingName }}</strong> package is awaiting
                                administrator review.
                            </p>
                            <p class="small text-muted mb-3">
                                You will receive access after the request is approved. No payment is processed
                                automatically.
                            </p>
                            <form method="POST" action="{{ route('account.subscription.cancel', $access->pending) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger w-100">
                                    <i class="bi bi-x-circle me-1" aria-hidden="true"></i> Cancel pending request
                                </button>
                            </form>
                        @else
                            @if ($access->message)
                                <div class="alert alert-warning small" role="alert">{{ $access->message }}</div>
                            @endif
                            <p class="mb-2">
                                Your account is ready. Choose an available package below to submit a subscription
                                request.
                            </p>
                            <p class="small text-muted mb-0">
                                @if ($paddleCheckoutEnabled)
                                    Complete checkout securely through Paddle. Access is activated after payment
                                    verification. Manual activation is also available.
                                @else
                                    An administrator reviews and activates each request manually. No payment gateway
                                    is connected to this website.
                                @endif
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="mt-5" id="plans">
                <div class="section-label">Plans</div>
                <h2 class="section-heading">Choose a subscription</h2>
                <p class="section-copy mb-4">
                    @if ($paddleCheckoutEnabled)
                        Choose a package and complete checkout securely. Access is activated after payment
                        verification. Manual activation remains available.
                    @else
                        Select the package that fits your timeline. Your request will be pending until an
                        administrator activates it.
                    @endif
                </p>

                @if (! $access->canRequestNew && ! $user->isAdministrator())
                    <div class="pricing-note mb-4">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        @if ($access->current)
                            You already have an active subscription. You can choose another package after it ends
                            or is cancelled.
                        @elseif ($access->upcoming)
                            Your scheduled {{ $upcomingName }} subscription starts on
                            {{ $access->upcoming->starts_at?->format('d M Y, H:i') }}.
                        @elseif ($access->pending)
                            You already have a pending request. You can choose another package after the request
                            is resolved.
                        @endif
                    </div>
                @endif

                <div class="alert alert-danger d-none" data-paddle-checkout-message role="alert"></div>

                <div class="row g-4">
                    @forelse ($packages as $package)
                        <div class="col-md-6">
                            <div class="pricing-card {{ $package->is_featured ? 'featured' : '' }}">
                                @if ($package->badge)
                                    <span class="pricing-badge">{{ $package->badge }}</span>
                                @endif
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="pricing-name">{{ $package->name }}</div>
                                    <i class="bi {{ $package->isLifetime() ? 'bi-infinity' : 'bi-calendar-check' }} text-primary fs-5" aria-hidden="true"></i>
                                </div>
                                <div class="pricing-price">
                                    <strong>{{ $package->formattedPrice() }}</strong>
                                    <span>{{ $package->billing_type->priceSuffix() }}</span>
                                </div>
                                <div class="pricing-billing">{{ $package->billingLabel() }}</div>
                                @if ($package->description)
                                    <p class="pricing-description">{{ $package->description }}</p>
                                @endif
                                <ul class="pricing-feature-list">
                                    @foreach ($package->features ?? [] as $feature)
                                        <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>{{ $feature }}</span></li>
                                    @endforeach
                                </ul>

                                @if ($user->isAdministrator())
                                    <button type="button" class="btn btn-light w-100" disabled>
                                        Administrator account
                                    </button>
                                @elseif ($access->canRequestNew)
                                    @if ($paddleCheckoutEnabled)
                                        <button type="button"
                                                class="btn {{ $package->is_featured ? 'btn-primary' : 'btn-outline-primary' }} w-100"
                                                data-paddle-checkout
                                                data-package-id="{{ $package->id }}">
                                            Continue with Paddle
                                        </button>
                                        <form method="POST" action="{{ route('account.subscription.store') }}" class="mt-2">
                                            @csrf
                                            <input type="hidden" name="package_id" value="{{ $package->id }}">
                                            <button type="submit" class="btn btn-link btn-sm text-muted p-0">
                                                Request manual activation instead
                                            </button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('account.subscription.store') }}">
                                            @csrf
                                            <input type="hidden" name="package_id" value="{{ $package->id }}">
                                            <button type="submit" class="btn {{ $package->is_featured ? 'btn-primary' : 'btn-outline-primary' }} w-100" data-submit-once>
                                                {{ $package->ctaLabel() }}
                                            </button>
                                        </form>
                                    @endif
                                @else
                                    <button type="button" class="btn btn-light w-100" disabled>
                                        Request already open
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="pricing-note mx-auto text-center">
                                No subscription packages are available right now. Please check back shortly.
                            </div>
                        </div>
                    @endforelse
                </div>

                <div class="pricing-note mx-auto mt-4">
                    <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                    @if ($paddleCheckoutEnabled)
                        Payments are processed securely by Paddle. Access is activated only after payment
                        verification. Manual activation remains available.
                    @else
                        Subscriptions are activated manually by the administrator. No automatic payment is processed
                        on this website.
                    @endif
                    Contact <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a> if you need help.
                </div>
            </div>

            @if ($subscriptionHistory->isNotEmpty())
                <div class="mt-5">
                    <div class="section-label">History</div>
                    <h2 class="section-heading">Subscription history</h2>

                    <div class="account-panel">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">Package</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Requested</th>
                                        <th scope="col">Access period</th>
                                        <th scope="col">Admin note</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($subscriptionHistory as $history)
                                        <tr>
                                            <td>{{ $history->historicalPackageName() ?? $history->package?->name ?? 'Deleted package' }}</td>
                                            <td>
                                                <span class="badge {{ $statusClasses[$history->status->value] }}">
                                                    {{ $history->status->label() }}
                                                </span>
                                            </td>
                                            <td class="small text-muted">
                                                {{ $history->created_at->format('d M Y, H:i') }}
                                            </td>
                                            <td class="small text-muted">
                                                @if ($history->starts_at)
                                                    {{ $history->starts_at->format('d M Y') }}
                                                    &ndash;
                                                    {{ $history->expires_at ? $history->expires_at->format('d M Y') : 'Lifetime' }}
                                                @else
                                                    Not activated
                                                @endif
                                            </td>
                                            <td class="small text-muted">
                                                {{ $history->admin_note ?: '—' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
    </div>


    @if ($paddleCheckoutEnabled && $paddleClientToken)
        @push('scripts')
            <div id="paddleCheckoutConfig"
                 data-client-token="{{ $paddleClientToken }}"
                 data-environment="{{ $paddleEnvironment }}"
                 data-store-url="{{ route('checkout.store') }}"
                 data-result-url="{{ route('checkout.result') }}"
                 hidden></div>
            <script src="https://cdn.paddle.com/paddle/v2/paddle.js"></script>
            <script src="{{ asset('js/paddle-checkout.js') }}"></script>
        @endpush
    @endif
</x-layouts.public>
