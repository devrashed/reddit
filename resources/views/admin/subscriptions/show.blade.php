@php
    $historicalPackage = $subscription->historicalPackage();
    $hasSnapshot = $subscription->hasPackageSnapshot();
    $historicalIsLifetime = $subscription->historicalIsLifetime();
    $currentPackage = $subscription->package;
    $packageChanged = $hasSnapshot && $currentPackage !== null && (
        $currentPackage->name !== ($historicalPackage['package_name'] ?? null)
        || (float) $currentPackage->price !== (float) ($historicalPackage['price'] ?? 0)
        || $currentPackage->billing_type->value !== ($historicalPackage['billing_type'] ?? null)
        || $currentPackage->duration_days !== ($historicalPackage['duration_days'] ?? null)
        || array_values($currentPackage->features ?? []) !== ($historicalPackage['features'] ?? [])
    );
@endphp

<x-layouts.admin title="Subscription Review">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Subscriptions', 'url' => route('admin.subscriptions.index')],
        ['label' => 'Review #'.$subscription->id],
    ]" />

    <x-page-header
        title="Subscription review"
        subtitle="{{ $subscription->user?->name }} · {{ $subscription->user?->email }}"
    >
        <x-slot:actions>
            <a href="{{ route('admin.subscriptions.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Back to subscriptions
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-heading">
                    <div>
                        <h2>Request details</h2>
                        <small>Request #{{ $subscription->id }}</small>
                    </div>
                    <span class="badge rounded-pill {{ $subscription->status->badgeClass() }}">
                        {{ $subscription->status->label() }}
                    </span>
                </div>

                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-sm-4 text-muted">User</dt>
                        <dd class="col-sm-8">
                            <div class="fw-semibold">{{ $subscription->user?->name ?? 'Deleted user' }}</div>
                            <div class="text-muted">{{ $subscription->user?->email }}</div>
                        </dd>

                        <dt class="col-sm-4 text-muted">
                            {{ $hasSnapshot ? 'Package at activation' : 'Package' }}
                        </dt>
                        <dd class="col-sm-8">
                            <div class="fw-semibold">
                                {{ $historicalPackage['package_name'] ?? 'Deleted package' }}
                            </div>
                            <div class="text-muted">
                                {{ $subscription->historicalPriceLabel() ?? '—' }}
                                · {{ $subscription->historicalBillingLabel() ?? 'Billing unavailable' }}
                                · {{ $subscription->historicalDurationLabel() }}
                            </div>
                            @unless ($hasSnapshot)
                                <div class="small text-muted mt-1">
                                    Legacy subscription — no activation snapshot was captured.
                                </div>
                            @endunless
                        </dd>

                        @if ($packageChanged)
                            <dt class="col-sm-4 text-muted">Current package record</dt>
                            <dd class="col-sm-8">
                                <div class="fw-semibold">{{ $currentPackage->name }}</div>
                                <div class="text-muted">
                                    {{ $currentPackage->formattedPrice() }}
                                    · {{ $currentPackage->billingLabel() }}
                                    · {{ $currentPackage->isLifetime() ? 'Lifetime' : $currentPackage->duration_days.' days' }}
                                </div>
                                <div class="small text-muted mt-1">
                                    Historical details above come from the activation snapshot. Current package
                                    data applies to future renewals and requests.
                                </div>
                            </dd>
                        @endif

                        @if ($hasSnapshot && ! empty($historicalPackage['features']))
                            <dt class="col-sm-4 text-muted">Snapshot features</dt>
                            <dd class="col-sm-8">
                                <ul class="mb-0 ps-3">
                                    @foreach ($historicalPackage['features'] as $feature)
                                        <li>{{ $feature }}</li>
                                    @endforeach
                                </ul>
                            </dd>
                        @endif

                        <dt class="col-sm-4 text-muted">Requested</dt>
                        <dd class="col-sm-8">{{ $subscription->created_at?->format('d M Y, H:i') ?? '—' }}</dd>

                        <dt class="col-sm-4 text-muted">Starts</dt>
                        <dd class="col-sm-8">{{ $subscription->starts_at?->format('d M Y, H:i') ?? 'Not activated' }}</dd>

                        <dt class="col-sm-4 text-muted">Expires</dt>
                        <dd class="col-sm-8">
                            {{ $subscription->expires_at?->format('d M Y, H:i') ?? ($historicalIsLifetime ? 'Lifetime — no expiry' : 'Not activated') }}
                        </dd>

                        <dt class="col-sm-4 text-muted">Activated at</dt>
                        <dd class="col-sm-8">{{ $subscription->activated_at?->format('d M Y, H:i') ?? '—' }}</dd>

                        <dt class="col-sm-4 text-muted">Activated by</dt>
                        <dd class="col-sm-8">{{ $subscription->activatedBy?->name ?? '—' }}</dd>
                    </dl>

                    <hr>

                    <div class="small">
                        <div class="text-muted mb-1">Admin note</div>
                        <div>{{ $subscription->admin_note ?: 'No admin note recorded.' }}</div>
                    </div>
                </div>
            </div>

            <div class="pricing-note">
                <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                Selecting a package does not mark it as paid. Verify payment or access approval outside this
                application before activating or renewing a subscription.
            </div>
        </div>

        <div class="col-lg-5">
            @if ($subscription->status->isPending())
                @can('subscriptions.approve')
                <div class="card mb-4">
                    <div class="card-heading">
                        <div>
                            <h2>Approve and activate</h2>
                            <small>Grant access immediately after manual verification.</small>
                        </div>
                    </div>

                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.subscriptions.activate', $subscription) }}">
                            @csrf

                            <div class="mb-3">
                                <label for="activation_date" class="form-label fw-semibold small">Activation date</label>
                                <input type="datetime-local"
                                       id="activation_date"
                                       name="activation_date"
                                       value="{{ old('activation_date', now()->format('Y-m-d\TH:i')) }}"
                                       class="form-control @error('activation_date') is-invalid @enderror"
                                       required>
                                <div class="form-text">
                                    Starter expiration is calculated automatically from this date.
                                    Lifetime access never expires.
                                </div>
                                @error('activation_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="activate_note" class="form-label fw-semibold small">Admin note (optional)</label>
                                <textarea id="activate_note"
                                          name="admin_note"
                                          rows="3"
                                          class="form-control @error('admin_note') is-invalid @enderror"
                                          placeholder="Payment verified outside the application.">{{ old('admin_note') }}</textarea>
                                @error('admin_note')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input @error('payment_confirmed') is-invalid @enderror"
                                       type="checkbox"
                                       name="payment_confirmed"
                                       id="activate_payment_confirmed"
                                       value="1"
                                       @checked(old('payment_confirmed'))
                                       required>
                                <label class="form-check-label small" for="activate_payment_confirmed">
                                    I confirm that payment or access approval was verified outside the application.
                                </label>
                                @error('payment_confirmed')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-success w-100">
                                <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Approve and activate
                            </button>
                        </form>
                    </div>
                </div>
                @endcan

                @can('subscriptions.reject')
                <div class="card">
                    <div class="card-heading">
                        <div>
                            <h2>Reject request</h2>
                            <small>Reject without granting access.</small>
                        </div>
                    </div>

                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.subscriptions.reject', $subscription) }}">
                            @csrf

                            <div class="mb-3">
                                <label for="reject_note" class="form-label fw-semibold small">Admin note (optional)</label>
                                <textarea id="reject_note"
                                          name="admin_note"
                                          rows="3"
                                          class="form-control"
                                          placeholder="Reason for rejection.">{{ old('admin_note') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="btn btn-outline-danger w-100"
                                    data-confirm="Reject this subscription request?"
                                    data-confirm-button="Reject request"
                                    data-confirm-variant="danger">
                                <i class="bi bi-x-circle me-1" aria-hidden="true"></i> Reject request
                            </button>
                        </form>
                    </div>
                </div>
                @endcan
            @elseif ($subscription->status->isActive())
                @if ($canRenew)
                    @can('subscriptions.renew')
                    <div class="card mb-4">
                        <div class="card-heading">
                            <div>
                                <h2>Renew subscription</h2>
                                <small>Extend access from the current expiry date.</small>
                            </div>
                        </div>

                        <div class="card-body">
                            <p class="small text-muted">
                                Adds {{ $subscription->package->duration_days }} days to the current expiry.
                                Confirm manual payment before renewing.
                            </p>

                            <form method="POST" action="{{ route('admin.subscriptions.renew', $subscription) }}">
                                @csrf

                                <div class="mb-3">
                                    <label for="renew_note" class="form-label fw-semibold small">Admin note (optional)</label>
                                    <textarea id="renew_note"
                                              name="admin_note"
                                              rows="3"
                                              class="form-control"
                                              placeholder="Renewal payment verified outside the application.">{{ old('admin_note') }}</textarea>
                                </div>

                                <div class="form-check mb-3">
                                    <input class="form-check-input"
                                           type="checkbox"
                                           name="payment_confirmed"
                                           id="renew_payment_confirmed"
                                           value="1"
                                           @checked(old('payment_confirmed'))
                                           required>
                                    <label class="form-check-label small" for="renew_payment_confirmed">
                                        I confirm that renewal payment or access approval was verified outside the application.
                                    </label>
                                </div>

                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> Renew subscription
                                </button>
                            </form>
                        </div>
                    </div>
                    @endcan
                @endif

                @can('subscriptions.cancel')
                <div class="card">
                    <div class="card-heading">
                        <div>
                            <h2>Cancel subscription</h2>
                            <small>Remove access immediately.</small>
                        </div>
                    </div>

                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.subscriptions.cancel', $subscription) }}">
                            @csrf

                            <div class="mb-3">
                                <label for="cancel_note" class="form-label fw-semibold small">Admin note (optional)</label>
                                <textarea id="cancel_note"
                                          name="admin_note"
                                          rows="3"
                                          class="form-control"
                                          placeholder="Reason for cancellation.">{{ old('admin_note') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="btn btn-outline-danger w-100"
                                    data-confirm="Cancel this active subscription?"
                                    data-confirm-button="Cancel subscription"
                                    data-confirm-variant="danger">
                                <i class="bi bi-slash-circle me-1" aria-hidden="true"></i> Cancel subscription
                            </button>
                        </form>
                    </div>
                </div>
                @endcan
            @elseif ($subscription->status->isExpired() && $canRenew)
                @can('subscriptions.renew')
                <div class="card">
                    <div class="card-heading">
                        <div>
                            <h2>Renew expired subscription</h2>
                            <small>Start a new access period from today.</small>
                        </div>
                    </div>

                    <div class="card-body">
                        <p class="small text-muted">
                            Adds a new {{ $subscription->package->duration_days }}-day period starting now.
                            Confirm manual payment before renewing.
                        </p>

                        <form method="POST" action="{{ route('admin.subscriptions.renew', $subscription) }}">
                            @csrf

                            <div class="mb-3">
                                <label for="expired_renew_note" class="form-label fw-semibold small">Admin note (optional)</label>
                                <textarea id="expired_renew_note"
                                          name="admin_note"
                                          rows="3"
                                          class="form-control"
                                          placeholder="Renewal payment verified outside the application.">{{ old('admin_note') }}</textarea>
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input"
                                       type="checkbox"
                                       name="payment_confirmed"
                                       id="expired_payment_confirmed"
                                       value="1"
                                       @checked(old('payment_confirmed'))
                                       required>
                                <label class="form-check-label small" for="expired_payment_confirmed">
                                    I confirm that renewal payment or access approval was verified outside the application.
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> Renew subscription
                            </button>
                        </form>
                    </div>
                </div>
                @endcan
            @else
                <div class="card">
                    <div class="card-body">
                        <div class="empty-state py-4">
                            <i class="bi bi-info-circle" aria-hidden="true"></i>
                            This subscription is {{ strtolower($subscription->status->label()) }}. No further action is
                            available. The user can submit a new request.
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts.admin>
