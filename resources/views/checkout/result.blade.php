<x-layouts.public title="Checkout status">
    <section class="section">
        <div class="container" style="max-width: 720px;">
            <div class="account-panel text-center">
                @if ($status === 'completed')
                    <div class="mb-3">
                        <i class="bi bi-hourglass-split text-primary display-5" aria-hidden="true"></i>
                    </div>
                    <h1 class="h3 mb-2">Payment submitted</h1>
                    <p class="text-muted mb-4">
                        Your checkout has been submitted. We are waiting for Paddle to confirm the payment.
                        Paid access starts only after the payment is verified and your email address is confirmed.
                    </p>
                @elseif ($status === 'cancelled')
                    <div class="mb-3">
                        <i class="bi bi-x-circle text-secondary display-5" aria-hidden="true"></i>
                    </div>
                    <h1 class="h3 mb-2">Checkout closed</h1>
                    <p class="text-muted mb-4">
                        The checkout was closed before a payment was confirmed. Your account and plan are saved;
                        you can resume the payment from the Billing page.
                    </p>
                @elseif ($status === 'error')
                    <div class="mb-3">
                        <i class="bi bi-exclamation-circle text-danger display-5" aria-hidden="true"></i>
                    </div>
                    <h1 class="h3 mb-2">Checkout not completed</h1>
                    <p class="text-muted mb-4">
                        We could not confirm this checkout. Please try again from the Billing page.
                    </p>
                @else
                    <div class="mb-3">
                        <i class="bi bi-hourglass-split text-primary display-5" aria-hidden="true"></i>
                    </div>
                    <h1 class="h3 mb-2">Checkout pending</h1>
                    <p class="text-muted mb-4">
                        We are waiting for payment confirmation. This page does not grant access.
                    </p>
                @endif

                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ route('billing') }}" class="btn btn-primary">
                        Go to Billing
                    </a>
                    <a href="{{ route('dashboard') }}" class="btn btn-light">
                        Go to dashboard
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
