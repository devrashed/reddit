<x-layouts.admin title="Deletion Request">
    <x-breadcrumb :items="[
        ['label' => 'Overview', 'url' => route('admin.dashboard')],
        ['label' => 'Deletion requests', 'url' => route('admin.account-deletions.index')],
        ['label' => 'Request #'.$deletionRequest->id],
    ]" />

    <x-page-header title="Deletion request" subtitle="{{ $deletionRequest->user?->name }} · {{ $deletionRequest->user?->email }}">
        <x-slot:actions>
            <a href="{{ route('admin.account-deletions.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Back to requests
            </a>
        </x-slot:actions>
    </x-page-header>

    <x-alert />

    @php($member = $deletionRequest->user)
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-heading">
                    <div><h2>Request</h2><small>Request #{{ $deletionRequest->id }}</small></div>
                    <span class="badge rounded-pill {{ $deletionRequest->status->badgeClass() }}">{{ $deletionRequest->status->label() }}</span>
                </div>
                <div class="card-body">
                    <dl class="row small mb-0">
                        <dt class="col-sm-4 text-muted">Member</dt>
                        <dd class="col-sm-8">{{ $member?->name ?? 'Deleted user' }} · {{ $member?->email }}</dd>
                        <dt class="col-sm-4 text-muted">Account</dt>
                        <dd class="col-sm-8">
                            {{ $member?->is_active ? 'Active' : 'Deactivated' }} ·
                            {{ $member?->hasVerifiedEmail() ? 'Email verified' : 'Email not verified' }} ·
                            joined {{ $member?->created_at?->format('d M Y') }}
                        </dd>
                        <dt class="col-sm-4 text-muted">Latest subscription</dt>
                        <dd class="col-sm-8">
                            @if ($member?->latestSubscription)
                                {{ $member->latestSubscription->package?->name }} · {{ $member->latestSubscription->status->label() }}
                            @else
                                None
                            @endif
                        </dd>
                        <dt class="col-sm-4 text-muted">Submitted</dt>
                        <dd class="col-sm-8">{{ $deletionRequest->created_at->format('d M Y, H:i') }}</dd>
                        <dt class="col-sm-4 text-muted">Decision</dt>
                        <dd class="col-sm-8">
                            @if ($deletionRequest->reviewed_at)
                                {{ $deletionRequest->status->label() }} {{ $deletionRequest->reviewed_at->format('d M Y, H:i') }}
                                by {{ $deletionRequest->reviewer?->name ?? 'a removed admin' }}
                            @else
                                —
                            @endif
                        </dd>
                        @if ($deletionRequest->executed_at)
                            <dt class="col-sm-4 text-muted">Executed</dt>
                            <dd class="col-sm-8">{{ $deletionRequest->executed_at->format('d M Y, H:i') }}</dd>
                        @endif
                        @if ($deletionRequest->rejection_reason)
                            <dt class="col-sm-4 text-muted">Rejection reason</dt>
                            <dd class="col-sm-8">{{ $deletionRequest->rejection_reason }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            @if ($deletionRequest->status->value === 'pending')
                @can('account_deletions.approve')
                <div class="card mb-4">
                    <div class="card-heading"><div><h2>Approve</h2></div></div>
                    <div class="card-body">
                        <p class="small text-muted">
                            Approving records the decision and emails the member. It does <strong>not</strong> delete or
                            deactivate the account; deletion is a separate step.
                        </p>
                        <form method="POST" action="{{ route('admin.account-deletions.approve', $deletionRequest) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary" data-submit-once>Approve request</button>
                        </form>
                    </div>
                </div>
                @endcan

                @can('account_deletions.reject')
                <div class="card">
                    <div class="card-heading"><div><h2>Reject</h2></div></div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.account-deletions.reject', $deletionRequest) }}">
                            @csrf
                            <label for="rejection_reason" class="form-label fw-semibold small">Reason (shown to the member)</label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="3" maxlength="2000"
                                      class="form-control mb-2 @error('rejection_reason') is-invalid @enderror" required>{{ old('rejection_reason') }}</textarea>
                            @error('rejection_reason')
                                <div class="invalid-feedback d-block mb-2">{{ $message }}</div>
                            @enderror
                            <button type="submit" class="btn btn-outline-danger" data-submit-once>Reject request</button>
                        </form>
                    </div>
                </div>
                @endcan
            @elseif ($deletionRequest->status->value === 'approved')
                @can('account_deletions.execute')
                <div class="card">
                    <div class="card-heading"><div><h2>Execute deletion</h2></div></div>
                    <div class="card-body">
                        <p class="small text-muted">
                            Anonymises the member: the name becomes "Deleted Member", the email is replaced, the password is
                            randomised, the account is deactivated and all sessions are removed. Subscription history is kept
                            without personal data. This cannot be undone.
                        </p>
                        <form method="POST" action="{{ route('admin.account-deletions.execute', $deletionRequest) }}">
                            @csrf
                            <button type="submit" class="btn btn-danger"
                                    data-confirm="Anonymise this member now? This cannot be undone."
                                    data-confirm-button="Anonymise member"
                                    data-confirm-variant="danger">
                                <i class="bi bi-person-x me-1" aria-hidden="true"></i> Execute deletion
                            </button>
                        </form>
                    </div>
                </div>
                @endcan
            @else
                <div class="card"><div class="card-body small text-muted">
                    This request is {{ $deletionRequest->status->value }} and can no longer be approved or rejected.
                </div></div>
            @endif
        </div>
    </div>
</x-layouts.admin>
