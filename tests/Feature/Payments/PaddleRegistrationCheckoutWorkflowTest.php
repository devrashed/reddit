<?php

namespace Tests\Feature\Payments;

use App\Enums\PostQualificationStatus;
use App\Enums\SubscriptionStatus;
use App\Models\BillingCustomer;
use App\Models\RedditPost;
use App\Models\Subreddit;
use App\Models\Subscription;
use App\Models\SubscriptionCheckout;
use App\Models\SubscriptionPackagePrice;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Services\Payments\Paddle\PaddleCatalogVerifier;
use App\Services\Payments\Paddle\PaddlePaymentService;
use App\Services\Subscriptions\SubscriptionAccessService;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Mockery;
use Paddle\SDK\Entities\Shared\Checkout;
use Paddle\SDK\Entities\Transaction;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsPaddleWebhookFixtures;
use Tests\Concerns\FakesFailingMail;
use Tests\Concerns\InteractsWithAdmins;
use Tests\Concerns\InteractsWithPaddle;
use Tests\TestCase;

/**
 * Phase 4C: package selection -> registration -> automatic Paddle checkout -> verification -> activation.
 */
class PaddleRegistrationCheckoutWorkflowTest extends TestCase
{
    use BuildsPaddleWebhookFixtures;
    use FakesFailingMail;
    use InteractsWithAdmins;
    use InteractsWithPaddle;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpPaddleFixtures();
    }

    /** @return array<string, string> */
    private function registrationPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ], $overrides);
    }

    private function verificationUrl(User $user): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->getKey(),
            'hash' => sha1($user->email),
        ]);
    }

    // ---------------------------------------------------------------- package selection

    public function test_guest_pricing_buttons_carry_only_the_package_slug(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('register', ['plan' => 'starter']).'"', false)
            ->assertSee('href="'.route('register', ['plan' => 'lifetime']).'"', false)
            ->assertDontSee('price=', false)
            ->assertDontSee('currency=', false);
    }

    public function test_inactive_packages_are_not_offered_on_the_pricing_page(): void
    {
        $this->lifetime->forceFill(['is_active' => false])->save();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('href="'.route('register', ['plan' => 'lifetime']).'"', false);
    }

    public function test_register_page_shows_the_selected_plan_from_the_database(): void
    {
        $this->get(route('register', ['plan' => 'starter']))
            ->assertOk()
            ->assertSee('Selected plan:')
            ->assertSee('Starter')
            ->assertSee('$29')
            ->assertSee('name="plan" value="starter"', false);
    }

    public function test_register_page_without_a_plan_still_works(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee('Selected plan:')
            ->assertDontSee('name="plan"', false);
    }

    public function test_register_page_rejects_unknown_and_inactive_plans_safely(): void
    {
        $this->get(route('register', ['plan' => 'does-not-exist']))
            ->assertRedirect(route('home').'#pricing')
            ->assertSessionHas('warning');

        $this->lifetime->forceFill(['is_active' => false])->save();

        $this->get(route('register', ['plan' => 'lifetime']))
            ->assertRedirect(route('home').'#pricing')
            ->assertSessionHas('warning');

        $this->get(route('register', ['plan' => ['starter']]))
            ->assertRedirect(route('home').'#pricing');
    }

    // ---------------------------------------------------------------- registration

    public function test_registration_with_a_plan_logs_in_and_continues_to_checkout_with_an_unverified_email(): void
    {
        Notification::fake();

        $this->post(route('register.store'), $this->registrationPayload(['plan' => 'starter']))
            ->assertRedirect(route('checkout.continue', ['plan' => 'starter']))
            ->assertSessionHas('success');

        $user = User::query()->where('email', 'jane@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertSame('User', $user->usertype);
        $this->assertTrue(Hash::check('Password123', $user->password));
        Notification::assertSentTo($user, VerifyEmail::class);

        // Registering alone never grants anything or creates payment records.
        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
        $this->assertSame(0, SubscriptionCheckout::query()->count());
    }

    public function test_registration_without_a_plan_goes_to_billing(): void
    {
        Notification::fake();

        $this->post(route('register.store'), $this->registrationPayload())
            ->assertRedirect(route('billing'));

        $this->assertAuthenticated();
    }

    public function test_registration_revalidates_the_plan_on_the_server(): void
    {
        $this->post(route('register.store'), $this->registrationPayload(['plan' => 'does-not-exist']))
            ->assertSessionHasErrors('plan');

        $this->lifetime->forceFill(['is_active' => false])->save();

        $this->post(route('register.store'), $this->registrationPayload(['plan' => 'lifetime']))
            ->assertSessionHasErrors('plan');

        $this->post(route('register.store'), $this->registrationPayload(['plan' => ['starter']]))
            ->assertSessionHasErrors('plan');

        $this->assertSame(0, User::query()->count());
        $this->assertGuest();
    }

    public function test_registration_ignores_client_supplied_price_currency_and_interval(): void
    {
        Notification::fake();

        $this->post(route('register.store'), $this->registrationPayload([
            'plan' => 'starter',
            'price' => '0.01',
            'amount' => '0.01',
            'currency' => 'EUR',
            'interval' => 'year',
            'package_id' => $this->lifetime->getKey(),
            'price_id' => 'pri_client_supplied',
        ]))->assertRedirect(route('checkout.continue', ['plan' => 'starter']));

        $this->assertSame(0, SubscriptionCheckout::query()->count());

        $this->actingAs(User::query()->firstOrFail())
            ->get(route('checkout.continue', ['plan' => 'starter']))
            ->assertOk()
            ->assertSee('$29')
            ->assertDontSee('0.01')
            ->assertDontSee('pri_client_supplied');
    }

    public function test_duplicate_emails_and_weak_passwords_are_still_rejected(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $this->post(route('register.store'), $this->registrationPayload(['plan' => 'starter']))
            ->assertSessionHasErrors('email');

        $this->post(route('register.store'), $this->registrationPayload([
            'email' => 'other@example.com', 'password' => 'short', 'password_confirmation' => 'short',
        ]))->assertSessionHasErrors('password');

        $this->assertSame(1, User::query()->count());
        $this->assertGuest();
    }

    public function test_registration_survives_a_mail_failure_without_leaking_details(): void
    {
        $this->failMail(message: 'SMTP secret-host-123 refused');

        $response = $this->post(route('register.store'), $this->registrationPayload(['plan' => 'starter']));

        $response->assertRedirect(route('checkout.continue', ['plan' => 'starter']));
        $response->assertSessionHas('success', fn (string $message): bool => ! str_contains($message, 'secret-host-123')
            && str_contains($message, 'could not send'));
        $this->assertAuthenticated();
        $this->assertFalse(User::query()->firstOrFail()->hasVerifiedEmail());
    }

    public function test_registration_never_verifies_the_email_even_when_the_flag_is_off(): void
    {
        config(['auth.email_verification' => false]);
        Notification::fake();

        $this->post(route('register.store'), $this->registrationPayload(['plan' => 'starter']));

        $this->assertFalse(User::query()->firstOrFail()->hasVerifiedEmail());
    }

    // ---------------------------------------------------------------- automatic checkout page

    public function test_checkout_continue_requires_authentication(): void
    {
        $this->get(route('checkout.continue', ['plan' => 'starter']))->assertRedirect(route('login'));
    }

    public function test_unverified_customer_reaches_checkout_which_opens_automatically(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('checkout.continue', ['plan' => 'starter']))
            ->assertOk()
            ->assertSee('Complete your payment')
            ->assertSee('Starter')
            ->assertSee('data-auto-start="1"', false)
            ->assertSee('data-package-id="'.$this->starter->getKey().'"', false)
            ->assertSee('sandbox-client-token')
            ->assertSee('paddle-checkout.js', false)
            ->assertSee('verify your email address');

        // Visiting the page never creates a payment, a checkout or a subscription.
        $this->assertSame(0, SubscriptionCheckout::query()->count());
        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
    }

    public function test_checkout_continue_rejects_missing_unknown_and_inactive_packages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('checkout.continue'))
            ->assertRedirect(route('billing'))->assertSessionHas('warning');
        $this->actingAs($user)->get(route('checkout.continue', ['plan' => 'nope']))
            ->assertRedirect(route('billing'))->assertSessionHas('warning');

        $this->lifetime->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->get(route('checkout.continue', ['plan' => 'lifetime']))
            ->assertRedirect(route('billing'))->assertSessionHas('warning');
    }

    public function test_checkout_continue_without_paddle_configuration_has_no_manual_fallback(): void
    {
        config(['paddle.environments.sandbox.client_token' => '']);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('checkout.continue', ['plan' => 'starter']))
            ->assertOk()
            ->assertSee('Online checkout is temporarily unavailable')
            ->assertDontSee('data-auto-start', false)
            ->assertDontSee('paddle-checkout.js', false);

        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_checkout_continue_is_blocked_while_a_subscription_request_or_payment_exists(): void
    {
        $active = User::factory()->create();
        Subscription::factory()->for($active)->create([
            'package_id' => $this->starter->getKey(),
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);

        $this->actingAs($active)->get(route('checkout.continue', ['plan' => 'starter']))
            ->assertRedirect(route('billing'));

        $manualPending = User::factory()->create();
        Subscription::factory()->for($manualPending)->create([
            'package_id' => $this->starter->getKey(),
            'status' => SubscriptionStatus::Pending,
        ]);

        $this->actingAs($manualPending)->get(route('checkout.continue', ['plan' => 'starter']))
            ->assertRedirect(route('billing'));

        $payer = $this->newPayer(verified: false);
        $this->newCheckout($payer, status: 'paid');

        $this->actingAs($payer)->get(route('checkout.continue', ['plan' => 'starter']))
            ->assertRedirect(route('billing'));
    }

    public function test_checkout_store_refuses_a_second_checkout_after_a_verified_payment(): void
    {
        $payer = $this->newPayer(verified: false);
        $paid = $this->newCheckout($payer, status: 'paid');

        $this->actingAs($payer)
            ->postJson(route('checkout.store'), ['package_id' => $this->starter->getKey()])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Your payment was received. Please verify your email address to finish activation.']);

        $paid->forceFill(['status' => 'needs_review'])->save();

        $this->actingAs($payer)
            ->postJson(route('checkout.store'), ['package_id' => $this->starter->getKey()])
            ->assertStatus(422);

        $this->assertSame(1, SubscriptionCheckout::query()->count());
    }

    public function test_inactive_customers_cannot_start_or_resume_checkout(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get(route('checkout.continue', ['plan' => 'starter']))->assertRedirect();
        $this->assertGuest();

        $user2 = User::factory()->create(['is_active' => false]);
        $this->actingAs($user2)
            ->postJson(route('checkout.store'), ['package_id' => $this->starter->getKey()])
            ->assertStatus(403);

        $this->assertSame(0, SubscriptionCheckout::query()->count());
    }

    public function test_administrators_are_sent_to_the_admin_area(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('checkout.continue', ['plan' => 'starter']))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_full_flow_register_then_checkout_creates_one_server_side_checkout(): void
    {
        Notification::fake();

        $this->post(route('register.store'), $this->registrationPayload(['plan' => 'starter']))
            ->assertRedirect(route('checkout.continue', ['plan' => 'starter']));

        $user = User::query()->firstOrFail();
        $this->bindPaddleMocks($user);

        $this->get(route('checkout.continue', ['plan' => 'starter']))->assertOk();

        $this->postJson(route('checkout.store'), ['package_id' => $this->starter->getKey(), 'amount' => '0.01'])
            ->assertOk()
            ->assertJson(['transaction_id' => 'txn_sandbox_checkout']);

        $checkout = SubscriptionCheckout::query()->sole();

        $this->assertSame('created', $checkout->status);
        $this->assertSame('29.00', $checkout->amount);
        $this->assertSame('pri_sandbox_starter', $checkout->provider_price_id);
        $this->assertSame(0, Subscription::query()->count());

        // A duplicate submission reuses the same checkout.
        $this->postJson(route('checkout.store'), ['package_id' => $this->starter->getKey()])->assertOk();
        $this->assertSame(1, SubscriptionCheckout::query()->count());
    }

    public function test_the_browser_result_page_variants_never_grant_access(): void
    {
        $user = $this->newPayer(verified: false);
        $this->newCheckout($user);

        foreach (['completed', 'cancelled', 'error', 'bogus'] as $status) {
            $this->actingAs($user)->get(route('checkout.result', ['status' => $status]))->assertOk()
                ->assertDontSee('manual activation')
                ->assertDontSee('Payment successful');
        }

        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame(0, SubscriptionPayment::query()->count());
        $this->assertSame('created', SubscriptionCheckout::query()->sole()->status);
    }

    // ---------------------------------------------------------------- verification and activation in either order

    public function test_payment_first_then_email_verification_activates_exactly_once(): void
    {
        $user = $this->newPayer(verified: false);
        $checkout = $this->newCheckout($user);

        $this->pay($checkout);

        $this->assertSame('paid', $checkout->fresh()->status);
        $this->assertSame(0, Subscription::query()->count());
        $this->assertFalse(app(SubscriptionAccessService::class)->for($user)->hasAccess);

        config(['auth.email_verification' => true]);
        $this->actingAs($user)->get(route('member.workspace'))->assertRedirect(route('verification.notice'));
        config(['auth.email_verification' => false]);
        $this->actingAs($user)->get(route('member.workspace'))->assertRedirect(route('billing'));

        $this->actingAs($user)->get($this->verificationUrl($user))->assertRedirect();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertSame('completed', $checkout->fresh()->status);
        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame(1, SubscriptionPayment::query()->count());
        $this->assertTrue(app(SubscriptionAccessService::class)->for($user->fresh())->hasAccess);
        $this->actingAs($user->fresh())->get(route('member.workspace'))->assertOk();

        // Re-clicking the link or a replayed payment never duplicates anything.
        $this->actingAs($user->fresh())->get($this->verificationUrl($user->fresh()));
        $this->assertSame(1, Subscription::query()->count());
        $this->assertSame(1, SubscriptionPayment::query()->count());
    }

    public function test_email_verification_first_then_payment_activates(): void
    {
        $user = $this->newPayer(verified: false);
        $checkout = $this->newCheckout($user);

        $this->actingAs($user)->get($this->verificationUrl($user))->assertRedirect();

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertSame(0, Subscription::query()->count());

        $this->pay($checkout);

        $this->assertSame('completed', $checkout->fresh()->status);
        $this->assertSame(1, Subscription::query()->count());
        $this->assertTrue(app(SubscriptionAccessService::class)->for($user->fresh())->hasAccess);
    }

    public function test_verification_without_a_payment_never_creates_a_subscription(): void
    {
        $user = $this->newPayer(verified: false);
        $this->newCheckout($user);

        $this->actingAs($user)->get($this->verificationUrl($user))->assertRedirect();

        $this->assertSame(0, Subscription::query()->count());
        $this->assertFalse(app(SubscriptionAccessService::class)->for($user->fresh())->hasAccess);
    }

    public function test_login_and_billing_never_activate_a_paid_but_unverified_customer(): void
    {
        $user = $this->newPayer(verified: false);
        $user->forceFill(['password' => Hash::make('Password123')])->save();
        $this->pay($this->newCheckout($user));

        $this->post(route('member.login.store'), ['email' => $user->email, 'password' => 'Password123'])
            ->assertRedirect(route('billing'));
        $this->get(route('billing'))->assertOk();
        $this->get(route('dashboard'));

        $this->assertSame(0, Subscription::query()->count());
        $this->assertSame('paid', SubscriptionCheckout::query()->sole()->status);
    }

    // ---------------------------------------------------------------- billing states

    public function test_billing_without_any_plan_invites_the_user_to_pick_one(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('billing'))
            ->assertOk()
            ->assertSee('No plan selected')
            ->assertSee(route('home').'#pricing', false)
            ->assertDontSee('data-checkout-state', false)
            ->assertDontSee('no payment gateway is connected');
    }

    public function test_billing_shows_a_resume_button_for_a_pending_checkout(): void
    {
        $user = $this->newPayer();
        $this->newCheckout($user);

        $this->actingAs($user)->get(route('billing'))
            ->assertOk()
            ->assertSee('data-checkout-state="pending"', false)
            ->assertSee('Resume checkout')
            ->assertSee('href="'.route('checkout.continue', ['plan' => 'starter']).'"', false);
    }

    public function test_billing_offers_a_retry_after_a_failed_or_expired_checkout(): void
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user, status: 'failed');

        $this->actingAs($user)->get(route('billing'))
            ->assertSee('data-checkout-state="retry"', false)
            ->assertSee('Payment not completed')
            ->assertSee('Try checkout again');

        $checkout->forceFill(['status' => 'created', 'expires_at' => now()->subMinute()])->save();

        $this->actingAs($user)->get(route('billing'))
            ->assertSee('data-checkout-state="retry"', false);

        $checkout->forceFill(['status' => 'expired'])->save();

        $this->actingAs($user)->get(route('billing'))
            ->assertSee('data-checkout-state="retry"', false);
    }

    public function test_billing_retry_for_an_inactive_package_points_to_pricing_instead(): void
    {
        $user = $this->newPayer();
        $this->newCheckout($user, status: 'failed');
        $this->starter->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->get(route('billing'))
            ->assertSee('data-checkout-state="retry"', false)
            ->assertSee('Choose a plan')
            ->assertDontSee(route('checkout.continue', ['plan' => 'starter']), false);
    }

    public function test_billing_tells_a_paid_unverified_customer_to_verify_and_offers_a_resend(): void
    {
        $user = $this->newPayer(verified: false);
        $this->pay($this->newCheckout($user));

        $this->actingAs($user)->get(route('billing'))
            ->assertOk()
            ->assertSee('data-checkout-state="verify"', false)
            ->assertSee('Payment received')
            ->assertSee('verify your email')
            ->assertSee('data-email-unverified', false)
            ->assertSee('Resend verification email')
            ->assertSee(route('verification.send'), false)
            ->assertDontSee('Resume checkout');
    }

    public function test_billing_resend_sends_a_verification_email_to_the_own_address(): void
    {
        Notification::fake();
        $user = $this->newPayer(verified: false);

        $this->actingAs($user)->from(route('billing'))->post(route('verification.send'))
            ->assertRedirect(route('billing'))
            ->assertSessionHas('success');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_billing_shows_review_and_finalising_states(): void
    {
        $user = $this->newPayer();
        $checkout = $this->newCheckout($user, status: 'needs_review');

        $this->actingAs($user)->get(route('billing'))
            ->assertSee('data-checkout-state="review"', false)
            ->assertSee('Payment under review');

        $checkout->forceFill(['status' => 'paid'])->save();

        $this->actingAs($user)->get(route('billing'))
            ->assertSee('data-checkout-state="finalising"', false)
            ->assertDontSee('data-email-unverified', false);
    }

    public function test_billing_shows_the_active_paddle_subscription_with_provider_aware_copy(): void
    {
        $subscription = $this->activatedStarter();
        $user = $subscription->user;
        $subscription->forceFill(['payment_provider' => 'paddle'])->save();

        $this->actingAs($user->fresh())->get(route('billing'))
            ->assertOk()
            ->assertSee('Starter')
            ->assertSee('Active')
            ->assertSee('Paid online with Paddle')
            ->assertDontSee('data-checkout-state', false)
            ->assertDontSee('no payment gateway is connected');
    }

    public function test_billing_shows_the_real_state_of_an_expired_subscription_without_a_stale_checkout_panel(): void
    {
        $user = User::factory()->create();
        $this->newCheckout($user, status: 'completed');
        Subscription::factory()->for($user)->create([
            'package_id' => $this->starter->getKey(),
            'status' => SubscriptionStatus::Expired,
            'starts_at' => now()->subMonths(2),
            'expires_at' => now()->subMonth(),
        ]);

        $this->actingAs($user)->get(route('billing'))
            ->assertOk()
            ->assertSee('Expired')
            ->assertDontSee('data-checkout-state', false);
    }

    public function test_billing_never_shows_another_customers_checkout(): void
    {
        $other = $this->newPayer();
        $this->newCheckout($other);
        $this->newCheckout($this->newPayer(), status: 'needs_review');

        $this->actingAs(User::factory()->create())->get(route('billing'))
            ->assertOk()
            ->assertSee('No plan selected')
            ->assertDontSee('data-checkout-state', false);
    }

    // ---------------------------------------------------------------- paid access gate

    /** @return array<string, array{0: bool}> */
    public static function verificationFlag(): array
    {
        return ['flag on' => [true], 'flag off' => [false]];
    }

    #[DataProvider('verificationFlag')]
    public function test_paid_access_needs_a_verified_email_regardless_of_the_flag(bool $flag): void
    {
        config(['auth.email_verification' => $flag]);
        $access = app(SubscriptionAccessService::class);

        $unverified = User::factory()->unverified()->create();
        $verified = User::factory()->create();
        $inactive = User::factory()->create(['is_active' => false]);
        $none = User::factory()->create();

        foreach ([$unverified, $verified, $inactive] as $user) {
            Subscription::factory()->for($user)->create([
                'package_id' => $this->starter->getKey(),
                'status' => SubscriptionStatus::Active,
                'starts_at' => now()->subDay(),
                'expires_at' => now()->addMonth(),
            ]);
        }

        $this->assertFalse($access->for($unverified)->hasAccess);
        $this->assertFalse($access->for($unverified)->emailVerified);
        $this->assertTrue($access->for($verified)->hasAccess);
        $this->assertFalse($access->for($inactive)->hasAccess);
        $this->assertFalse($access->for($none)->hasAccess);
    }

    public function test_paid_routes_are_gated_consistently_for_unverified_members_even_when_the_flag_is_off(): void
    {
        config(['auth.email_verification' => false]);
        $post = $this->createPost();
        $user = User::factory()->unverified()->create();
        Subscription::factory()->for($user)->create([
            'package_id' => $this->starter->getKey(),
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);

        $this->actingAs($user)->get(route('member.workspace'))->assertRedirect(route('billing'));
        $this->actingAs($user)->get(route('member.opportunities.show', $post))->assertRedirect(route('billing'));
        $this->actingAs($user)->getJson(route('member.workspace'))->assertForbidden();

        // Non-paid pages and billing stay reachable.
        $this->actingAs($user)->get(route('billing'))->assertOk();
        $this->actingAs($user)->get(route('verification.notice'))->assertOk();
        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertDontSee($post->title);
    }

    public function test_verified_subscribers_keep_full_access_on_every_paid_route(): void
    {
        $post = $this->createPost();
        $user = User::factory()->create();
        Subscription::factory()->for($user)->create([
            'package_id' => $this->starter->getKey(),
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
        ]);

        $this->actingAs($user)->get(route('member.workspace'))->assertOk();
        $this->actingAs($user)->get(route('member.opportunities.show', $post))->assertOk();
        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee($post->title);
    }

    public function test_verified_members_without_a_subscription_are_sent_to_their_account(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('member.workspace'))
            ->assertRedirect(route('account.show'));
    }

    // ---------------------------------------------------------------- manual subscription compatibility

    public function test_manual_requests_still_work_for_a_verified_member_without_a_card_checkout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('account.subscription.store'), ['package_id' => $this->starter->getKey()])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Subscription::query()->where('payment_provider', 'manual')->count());
    }

    public function test_manual_requests_are_blocked_while_a_card_checkout_is_live_or_paid(): void
    {
        $user = User::factory()->create();
        $checkout = $this->newCheckout($user);

        foreach (['created', 'paid', 'needs_review'] as $status) {
            $checkout->forceFill(['status' => $status])->save();

            $this->actingAs($user)
                ->post(route('account.subscription.store'), ['package_id' => $this->starter->getKey()])
                ->assertSessionHasErrors('package_id');
        }

        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_manual_requests_work_again_after_a_failed_or_expired_checkout(): void
    {
        $user = User::factory()->create();
        $checkout = $this->newCheckout($user, status: 'failed');

        $this->actingAs($user)
            ->post(route('account.subscription.store'), ['package_id' => $this->starter->getKey()])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Subscription::query()->count());

        $user2 = User::factory()->create();
        $this->newCheckout($user2)->forceFill(['expires_at' => now()->subMinute()])->save();

        app(SubscriptionService::class)->request($user2, $this->starter);

        $this->assertSame(2, Subscription::query()->count());
        $this->assertNotNull($checkout);
    }

    public function test_a_pending_manual_request_blocks_a_card_checkout_for_the_same_customer(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->create([
            'package_id' => $this->starter->getKey(),
            'status' => SubscriptionStatus::Pending,
        ]);

        $this->actingAs($user)
            ->postJson(route('checkout.store'), ['package_id' => $this->starter->getKey()])
            ->assertStatus(422);

        $this->assertSame(0, SubscriptionCheckout::query()->count());
    }

    public function test_manual_service_raises_a_validation_error_for_an_open_card_checkout(): void
    {
        $user = User::factory()->create();
        $this->newCheckout($user);

        $this->expectException(ValidationException::class);

        app(SubscriptionService::class)->request($user, $this->starter);
    }

    // ---------------------------------------------------------------- navigation

    public function test_public_pages_expose_login_but_no_public_signup_links(): void
    {
        foreach ([route('home'), route('privacy-policy'), route('terms-and-conditions')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('Login')
                ->assertDontSee('Get Started')
                ->assertDontSee('Create account')
                ->assertDontSee('href="'.route('register').'"', false);
        }
    }

    public function test_internal_registration_urls_keep_working(): void
    {
        $this->get(route('register'))->assertOk();
        $this->get(route('register', ['tab' => 'login']))->assertOk()->assertSee('Welcome back');
    }

    // ---------------------------------------------------------------- helpers

    private function createPost(): RedditPost
    {
        $subreddit = Subreddit::factory()->create();

        return RedditPost::query()->create([
            'subreddit_id' => $subreddit->getKey(),
            'reddit_id' => 'phase4c',
            'title' => 'Phase four c opportunity',
            'selftext' => 'A real customer pain point from the community.',
            'author' => 'founder_phase4c',
            'score' => 10,
            'num_comments' => 4,
            'upvote_ratio' => 0.9,
            'permalink' => "/r/{$subreddit->name}/comments/phase4c/post/",
            'post_url' => "https://www.reddit.com/r/{$subreddit->name}/comments/phase4c/post/",
            'is_self' => true,
            'reddit_created_at' => now()->subDay(),
            'first_fetched_at' => now()->subDay(),
            'last_fetched_at' => now(),
            'qualification_status' => PostQualificationStatus::Qualified,
        ]);
    }

    private function bindPaddleMocks(User $user): void
    {
        $payment = Mockery::mock(PaddlePaymentService::class);
        $catalog = Mockery::mock(PaddleCatalogVerifier::class);
        $mapping = SubscriptionPackagePrice::query()
            ->where('subscription_package_id', $this->starter->getKey())
            ->where('environment', 'sandbox')
            ->firstOrFail();
        $customer = BillingCustomer::query()->create([
            'user_id' => $user->getKey(),
            'provider' => 'paddle',
            'environment' => 'sandbox',
            'provider_customer_id' => 'ctm_sandbox_flow',
        ]);

        $payment->shouldReceive('packagePrice')->andReturn($mapping);
        $payment->shouldReceive('findOrCreateCustomer')->once()->andReturn($customer);

        $transaction = Mockery::mock(Transaction::class);
        $transaction->id = 'txn_sandbox_checkout';
        $transaction->checkout = new Checkout('https://sandbox.paddle.test/checkout');

        $payment->shouldReceive('createTransaction')->once()->andReturn($transaction);
        $catalog->shouldReceive('verify')->once()->andReturnNull();

        $this->app->instance(PaddlePaymentService::class, $payment);
        $this->app->instance(PaddleCatalogVerifier::class, $catalog);
    }
}
