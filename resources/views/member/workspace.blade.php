@php
    $historicalPackage = $subscription->historicalPackage();
    $workspaceName = $historicalPackage['package_name'] ?? ($subscription->package?->name ?? 'Subscription');
    $workspacePrice = $subscription->historicalPriceLabel() ?? $subscription->package?->formattedPrice() ?? '—';
    $workspaceBilling = $subscription->historicalBillingLabel() ?? $subscription->package?->billingLabel() ?? '';
    $workspaceFeatures = $subscription->historicalFeatures();
@endphp

<x-layouts.public title="Member workspace">
    <section class="section">
        <div class="container account-shell">
            <div class="section-label">Member workspace</div>
            <h1 class="section-heading">Welcome, {{ $user->name }}</h1>
            <p class="section-copy mb-4">
                Your {{ $workspaceName }} subscription is active. You have access to the
                Opportunity Radar member workspace.
            </p>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="account-panel h-100">
                        <h2>Subscription access</h2>
                        <dl class="account-meta mb-0">
                            <div>
                                <dt>{{ $subscription->hasPackageSnapshot() ? 'Package at activation' : 'Package' }}</dt>
                                <dd>{{ $workspaceName }}</dd>
                            </div>
                            <div>
                                <dt>Status</dt>
                                <dd><span class="badge text-bg-success">{{ $subscription->status->label() }}</span></dd>
                            </div>
                            <div>
                                <dt>Activation date</dt>
                                <dd>{{ $subscription->starts_at?->format('d M Y, H:i') ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt>Expiration date</dt>
                                <dd>
                                    @if ($subscription->expires_at)
                                        {{ $subscription->expires_at->format('d M Y, H:i') }}
                                    @else
                                        Lifetime — no expiry
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt>Remaining days</dt>
                                <dd>
                                    @if ($access->remainingDays === null)
                                        Lifetime — no expiry
                                    @else
                                        {{ $access->remainingDays }} {{ \Illuminate\Support\Str::plural('day', $access->remainingDays) }} remaining
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt>Billing</dt>
                                <dd>
                                    {{ $workspacePrice }}
                                    {{ $workspaceBilling }}
                                </dd>
                            </div>
                        </dl>

                        @if ($subscription->admin_note)
                            <div class="small text-muted mt-3">
                                <strong>Admin note:</strong> {{ $subscription->admin_note }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="account-panel h-100">
                        <h2>Included features</h2>
                        @if (! empty($workspaceFeatures))
                            <ul class="pricing-feature-list">
                                @foreach ($workspaceFeatures as $feature)
                                    <li>
                                        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="small text-muted">No features are listed for this package.</p>
                        @endif

                        <a href="{{ route('dashboard') }}" class="btn btn-outline-primary w-100">
                            <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i> Back to dashboard
                        </a>
                    </div>
                </div>
            </div>

            <div class="pricing-note mx-auto mt-4">
                <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                Your access was activated manually by an administrator. Contact
                <a href="mailto:{{ config('admin.email', 'admin@example.com') }}">{{ config('admin.email', 'admin@example.com') }}</a>
                if you need help with your subscription.
            </div>
        </div>
    </section>
</x-layouts.public>
