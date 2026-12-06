<x-layouts.public title="Data Export">
    <x-slot:sidebar>
        <x-member.nav :access="$access" />
    </x-slot:sidebar>

    <div class="member-page">
        <div class="member-page-heading">
            <div>
                <div class="section-label">Account</div>
                <h1 class="member-page-title">Data export</h1>
                <p class="member-page-subtitle">Download a copy of your own account data.</p>
            </div>
        </div>

        <x-alert />

        <div class="row g-4">
            <div class="col-lg-6">
                <section class="member-detail-card">
                    <h2>Request an export</h2>
                    <ul class="member-bullet-list">
                        <li>The file is JSON and contains only your own account details, subscriptions and deletion requests.</li>
                        <li>Passwords and sign-in tokens are never included.</li>
                        <li>The download is available for {{ $expiryHours }} hours, then it is deleted.</li>
                        <li>Store the file securely: anyone who has it can read your data.</li>
                    </ul>

                    <form method="POST" action="{{ route('account.export.store') }}" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="export_current_password" class="form-label fw-semibold small">Current password</label>
                            <input type="password"
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   id="export_current_password"
                                   name="current_password"
                                   required
                                   autocomplete="current-password">
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary" data-submit-once>
                            <i class="bi bi-download me-1" aria-hidden="true"></i> Request export
                        </button>
                    </form>
                </section>
            </div>

            <div class="col-lg-6">
                <section class="member-detail-card">
                    <h2>Your exports</h2>
                    @forelse ($exports as $item)
                        <div class="mb-3 small">
                            <span class="badge rounded-pill {{ $item->status->badgeClass() }}">{{ $item->status->label() }}</span>
                            <span class="text-muted ms-1">Requested {{ $item->created_at->format('d M Y, H:i') }}</span>
                            @if ($item->completed_at)
                                <div class="text-muted">Ready {{ $item->completed_at->format('d M Y, H:i') }}</div>
                            @endif
                            @if ($item->expires_at)
                                <div class="text-muted">{{ $item->expires_at->isFuture() ? 'Available until' : 'Expired' }} {{ $item->expires_at->format('d M Y, H:i') }}</div>
                            @endif
                            @if ($item->isDownloadable())
                                <a href="{{ route('account.export.download', $item) }}" class="btn btn-sm btn-outline-primary mt-1">
                                    <i class="bi bi-file-earmark-arrow-down me-1" aria-hidden="true"></i> Download JSON
                                </a>
                            @endif
                        </div>
                    @empty
                        <p class="small text-muted mb-0">You have not requested an export.</p>
                    @endforelse
                </section>
            </div>
        </div>
    </div>
</x-layouts.public>
