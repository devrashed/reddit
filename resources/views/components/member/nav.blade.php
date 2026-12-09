@props(['access'])

@php
    $badgeClass = match ($access->status?->value) {
        'active' => 'text-bg-success',
        'pending' => 'text-bg-warning',
        'expired', 'cancelled' => 'text-bg-secondary',
        'rejected' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };

    $displayPlanName = $access->display?->historicalPackageName() ?? $access->package?->name;
@endphp

<nav class="member-nav" aria-label="Member navigation">
    <p class="member-nav-label">Member area</p>

    <a href="{{ route('dashboard') }}"
       class="member-nav-link {{ request()->routeIs('dashboard', 'member.opportunities.*') ? 'active' : '' }}">
        <i class="bi bi-grid-1x2" aria-hidden="true"></i>
        <span>Dashboard</span>
    </a>

    <a href="{{ route('account.show') }}"
       class="member-nav-link {{ request()->routeIs('account.show') ? 'active' : '' }}">
        <i class="bi bi-person-gear" aria-hidden="true"></i>
        <span>My Account</span>
    </a>

    <a href="{{ route('account.profile.edit') }}"
       class="member-nav-link {{ request()->routeIs('account.profile.*') ? 'active' : '' }}">
        <i class="bi bi-person-vcard" aria-hidden="true"></i>
        <span>Profile</span>
    </a>

    <a href="{{ route('billing') }}"
       class="member-nav-link {{ request()->routeIs('billing') ? 'active' : '' }}">
        <i class="bi bi-credit-card" aria-hidden="true"></i>
        <span>Billing</span>
    </a>

    <a href="{{ route('account.password.edit') }}"
       class="member-nav-link {{ request()->routeIs('account.password.*') ? 'active' : '' }}">
        <i class="bi bi-key" aria-hidden="true"></i>
        <span>Change Password</span>
    </a>

    <a href="{{ route('account.export.show') }}"
       class="member-nav-link {{ request()->routeIs('account.export.*') ? 'active' : '' }}">
        <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i>
        <span>Data Export</span>
    </a>

    <a href="{{ route('account.deletion.show') }}"
       class="member-nav-link {{ request()->routeIs('account.deletion.*') ? 'active' : '' }}">
        <i class="bi bi-person-x" aria-hidden="true"></i>
        <span>Delete Account</span>
    </a>

    @if ($access->display && $access->package)
        <div class="member-nav-plan">
            <span class="member-nav-plan-label">Current plan</span>
            <strong>{{ $displayPlanName }}</strong>
            <span class="badge {{ $badgeClass }} align-self-start">{{ $access->statusLabel() }}</span>

            @if ($access->current)
                @if ($access->remainingDays === null)
                    <small>Lifetime access</small>
                @else
                    <small>{{ $access->remainingDays }} {{ \Illuminate\Support\Str::plural('day', $access->remainingDays) }} remaining</small>
                @endif
            @elseif ($access->pending)
                <small>Awaiting admin approval</small>
            @elseif ($access->upcoming?->starts_at)
                <small>Starts {{ $access->upcoming->starts_at->format('d M Y') }}</small>
            @elseif ($access->isExpired())
                <small>Expired — renew access</small>
            @endif

            <a href="{{ route('billing') }}">Manage billing</a>
        </div>
    @endif
</nav>
