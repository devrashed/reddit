@php
    $statusClasses = [
        'pending' => 'is-pending',
        'active' => 'is-active',
        'expired' => 'is-expired',
        'cancelled' => 'is-cancelled',
        'rejected' => 'is-rejected',
    ];

    $displaySubscription = $access->display;
    $historicalPackage = $displaySubscription?->historicalPackage() ?? [];
    $historicalName = $historicalPackage['package_name'] ?? $access->package?->name;
    $historicalPrice = $displaySubscription?->historicalPriceLabel() ?? $access->package?->formattedPrice();
    $historicalBilling = $displaySubscription?->historicalBillingLabel() ?? $access->package?->billingLabel();
    $historicalIsLifetime = $displaySubscription?->historicalIsLifetime()
        ?? $access->package?->isLifetime()
        ?? false;
@endphp

<x-layouts.public title="Billing">
    <x-slot:sidebar>
        <x-member.nav :access="$access" />
    </x-slot:sidebar>

    <div class="member-page billing-page">
        <div class="billing-page-heading">
            <h1>Billing</h1>
            <p>Review your subscription and payment details</p>
        </div>

        <x-alert />

        <section class="billing-current-card">
            @if ($access->display && $access->package)
                <div class="billing-current-head">
                    <div>
                        <span class="billing-eyebrow">Current plan</span>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h2>{{ $historicalName }}</h2>
                            @if ($access->status)
                                <span class="billing-status {{ $statusClasses[$access->status->value] ?? '' }}">
                                    {{ $access->statusLabel() }}
                                </span>
                            @endif
                        </div>
                        <p class="billing-current-price">
                            {{ $historicalPrice }}
                            <span aria-hidden="true">&middot;</span>
                            {{ $historicalBilling }}
                        </p>
                    </div>

                    <a href="{{ route('account.show') }}" class="billing-edit-btn">Manage plan</a>
                </div>

                <div class="billing-current-grid">
                    <div>
                        <span>Activation date</span>
                        <strong>{{ $access->display->starts_at?->format('d M Y') ?? 'Not activated' }}</strong>
                    </div>
                    <div>
                        <span>Expiration date</span>
                        <strong>
                            @if ($access->display->expires_at)
                                {{ $access->display->expires_at->format('d M Y') }}
                            @elseif ($historicalIsLifetime)
                                Lifetime — no expiry
                            @else
                                Not set
                            @endif
                        </strong>
                    </div>
                    <div>
                        <span>Remaining days</span>
                        <strong>
                            @if ($access->current)
                                @if ($access->remainingDays === null)
                                    Lifetime — no expiry
                                @else
                                    {{ $access->remainingDays }} {{ \Illuminate\Support\Str::plural('day', $access->remainingDays) }} remaining
                                @endif
                            @elseif ($access->pending)
                                Awaiting admin approval
                            @else
                                Not active
                            @endif
                        </strong>
                    </div>
                </div>

                <p class="billing-current-note">
                    <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                    Manual activation — no payment gateway is connected. An administrator verifies payment
                    outside the application before enabling access.
                    @if ($access->display->admin_note)
                        <span class="d-block mt-1">Admin note: {{ $access->display->admin_note }}</span>
                    @endif
                </p>
            @else
                <div class="member-empty-state member-empty-state-compact">
                    <i class="bi bi-credit-card" aria-hidden="true"></i>
                    <h3>No plan selected</h3>
                    <p>Choose an available subscription package from your account page to request access.</p>
                    <a href="{{ route('account.show') }}" class="btn btn-primary btn-sm">
                        Choose a subscription
                    </a>
                </div>
            @endif
        </section>

        <section class="billing-section">
            <div class="billing-section-head">
                <h2>Transaction history</h2>
                <span class="billing-history-count">
                    {{ number_format($history->count()) }}
                    {{ \Illuminate\Support\Str::plural('record', $history->count()) }}
                </span>
            </div>

            @if ($history->isEmpty())
                <div class="member-empty-state member-empty-state-compact">
                    <i class="bi bi-receipt" aria-hidden="true"></i>
                    <p>No billing history is available yet.</p>
                </div>
            @else
                <div class="billing-table-wrap">
                    <table class="billing-table">
                        <thead>
                            <tr>
                                <th scope="col">Plan</th>
                                <th scope="col">Date</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="text-end">Amount</th>
                                <th scope="col" class="billing-chevron-col"><span class="visually-hidden">Details</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($history as $subscription)
                                @php
                                    $historyPackage = $subscription->historicalPackage();
                                    $historyName = $historyPackage['package_name'] ?? 'Deleted package';
                                    $historyBilling = $subscription->historicalBillingLabel() ?? 'Billing unavailable';
                                @endphp
                                <tr>
                                    <td>
                                        <strong>{{ $historyName }}</strong>
                                        <div class="billing-muted">
                                            {{ $historyBilling }}
                                            @if ($subscription->hasPackageSnapshot())
                                                &middot; Activation snapshot
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-nowrap">
                                        {{ ($subscription->activated_at ?? $subscription->created_at)?->format('n/j/Y') ?? '—' }}
                                    </td>
                                    <td>
                                        <span class="billing-status {{ $statusClasses[$subscription->status->value] ?? '' }}">
                                            {{ $subscription->status->label() }}
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        {{ $subscription->historicalPriceLabel() ?? '—' }}
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('account.show') }}"
                                           class="billing-row-link"
                                           aria-label="View {{ $historyName }} details">
                                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="billing-section">
            <div class="billing-section-head">
                <h2>Billing information</h2>
                <a href="{{ route('account.show') }}" class="billing-edit-btn">Edit</a>
            </div>

            <div class="billing-info-list">
                <div>
                    <span>Billing email</span>
                    <strong>{{ $user->email }}</strong>
                </div>
                <div>
                    <span>Name</span>
                    <strong>{{ $user->name }}</strong>
                </div>
            </div>
        </section>

        <p class="billing-footnote">
            Need help with a renewal or payment verification?
            <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
        </p>
    </div>
</x-layouts.public>
