<x-layouts.public title="Delete Account">
    <x-slot:sidebar>
        <x-member.nav :access="$access" />
    </x-slot:sidebar>

    <div class="member-page">
        <div class="member-page-heading">
            <div>
                <div class="section-label">Account</div>
                <h1 class="member-page-title">Delete account</h1>
                <p class="member-page-subtitle">Ask an administrator to delete your account.</p>
            </div>
        </div>

        <x-alert />

        <div class="row g-4">
            <div class="col-lg-7">
                @if ($openRequest)
                    <section class="member-detail-card">
                        <h2>Your request</h2>
                        <p class="mb-1">
                            Status:
                            <span class="badge rounded-pill {{ $openRequest->status->badgeClass() }}">{{ $openRequest->status->label() }}</span>
                        </p>
                        <p class="small text-muted">Submitted {{ $openRequest->created_at->format('d M Y, H:i') }}</p>

                        @if ($openRequest->status->value === 'pending')
                            <p>An administrator will review your request. Your account is still active and nothing has been deleted.</p>
                            <form method="POST" action="{{ route('account.deletion.cancel', $openRequest) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary" data-submit-once>Cancel request</button>
                            </form>
                        @else
                            <p>
                                An administrator approved your request on {{ $openRequest->reviewed_at?->format('d M Y') }}.
                                Your account has <strong>not</strong> been deleted yet, and an approved request can no longer be cancelled here.
                                Contact support if you have changed your mind.
                            </p>
                        @endif
                    </section>
                @else
                    <section class="member-detail-card">
                        <h2>Request account deletion</h2>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                            Your account will <strong>not</strong> be deleted immediately. An administrator must review and
                            approve the request. Once an approved deletion is carried out you will lose access, and deletion
                            may be irreversible.
                        </div>

                        <form method="POST" action="{{ route('account.deletion.store') }}" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label for="deletion_current_password" class="form-label fw-semibold small">Current password</label>
                                <input type="password"
                                       class="form-control @error('current_password') is-invalid @enderror"
                                       id="deletion_current_password"
                                       name="current_password"
                                       required
                                       autocomplete="current-password">
                                @error('current_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-check mb-3">
                                <input type="checkbox"
                                       class="form-check-input @error('confirm') is-invalid @enderror"
                                       id="confirm"
                                       name="confirm"
                                       value="1"
                                       required>
                                <label for="confirm" class="form-check-label small">
                                    I understand that I am asking for my account to be deleted and that this may be irreversible.
                                </label>
                                @error('confirm')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-danger" data-submit-once>
                                <i class="bi bi-person-x me-1" aria-hidden="true"></i> Submit deletion request
                            </button>
                        </form>
                    </section>
                @endif
            </div>

            <div class="col-lg-5">
                <section class="member-detail-card">
                    <h2>Request history</h2>
                    @forelse ($requests as $item)
                        <div class="mb-3 small">
                            <div>
                                <span class="badge rounded-pill {{ $item->status->badgeClass() }}">{{ $item->status->label() }}</span>
                                <span class="text-muted ms-1">{{ $item->created_at->format('d M Y') }}</span>
                            </div>
                            @if ($item->reviewed_at)
                                <div class="text-muted">Decision: {{ $item->reviewed_at->format('d M Y, H:i') }}</div>
                            @endif
                            @if ($item->status->value === 'rejected' && $item->rejection_reason)
                                <div>Reason: {{ $item->rejection_reason }}</div>
                            @endif
                        </div>
                    @empty
                        <p class="small text-muted mb-0">You have not made a deletion request.</p>
                    @endforelse
                </section>
            </div>
        </div>
    </div>
</x-layouts.public>
