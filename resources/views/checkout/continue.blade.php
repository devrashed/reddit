<x-layouts.public title="Complete your payment">
    <section class="section">
        <div class="container" style="max-width: 720px;">
            <div class="account-panel text-center">
                <x-alert />

                <h1 class="h3 mb-2">Complete your payment</h1>
                <p class="text-muted mb-3">
                    {{ $package->name }} &middot; {{ $package->formattedPrice() }}
                    {{ $package->billing_type->priceSuffix() }}
                </p>

                @unless ($emailVerified)
                    <p class="small text-muted mb-3" data-verify-hint>
                        Please also verify your email address using the link we sent you. Paid access starts only
                        after both the payment and the email verification are complete.
                    </p>
                @endunless

                <div class="alert alert-danger d-none" data-paddle-checkout-message role="alert"></div>

                @if ($paddleEnabled)
                    <button type="button"
                            class="btn btn-primary"
                            data-paddle-checkout
                            data-auto-start="1"
                            data-package-id="{{ $package->id }}">
                        Open secure checkout
                    </button>
                @else
                    <div class="alert alert-warning" data-checkout-unavailable>
                        Online checkout is temporarily unavailable. Your account and selected plan are saved.
                        Please try again later from the Billing page.
                    </div>
                @endif

                <div class="mt-3">
                    <a href="{{ route('billing') }}" class="btn btn-link btn-sm">Go to Billing</a>
                </div>
            </div>
        </div>
    </section>

    @if ($paddleEnabled)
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
