<x-layouts.public title="Privacy Policy" description="Privacy policy for Opportunity Radar.">
    <section class="legal-page">
        <div class="container">
            <div class="legal-card">
                <div class="section-label">Legal</div>
                <h1>Privacy Policy</h1>
                <p class="mt-3">
                    Opportunity Radar stores account details and research data required to provide the
                    service. Account passwords are hashed. AI provider credentials, when saved through the
                    admin settings page, are encrypted at rest.
                </p>

                <h2>Information we store</h2>
                <p>
                    We store the name and email address supplied during registration, subscription status
                    managed by the administrator, imported Reddit post data, and generated AI reports.
                </p>

                <h2>Payment information</h2>
                <p>
                    This version does not process payments automatically and does not store payment card
                    details. Subscriptions are activated manually by the administrator.
                </p>

                <h2>Contact</h2>
                <p class="mb-0">
                    For privacy questions, contact the administrator at
                    <a href="mailto:{{ config('admin.email', 'admin@example.com') }}">{{ config('admin.email', 'admin@example.com') }}</a>.
                </p>
            </div>
        </div>
    </section>
</x-layouts.public>
