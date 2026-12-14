<?php

namespace Tests\Feature;

use App\Enums\PostQualificationStatus;
use App\Enums\SubscriptionStatus;
use App\Models\AiAnalysis;
use App\Models\BusinessIdea;
use App\Models\RedditPost;
use App\Models\Subreddit;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class UserDashboardTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    public function test_guests_are_redirected_to_login_from_the_user_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_users_without_a_subscription_see_the_dashboard_onboarding_state(): void
    {
        $user = User::factory()->create(['name' => 'Dashboard Member']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Welcome back, Dashboard Member')
            ->assertSee('You do not have a subscription yet.')
            ->assertSee('Choose a subscription')
            ->assertSee('member-sidebar')
            ->assertDontSee('Your subscription request is awaiting Admin approval.');
    }

    public function test_pending_users_see_the_awaiting_approval_message_and_no_feed(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->create([
            'package_id' => $this->package('starter')->id,
        ]);
        $post = $this->createPost(Subreddit::factory()->create(), 'pending-feed', [
            'title' => 'Hidden pending opportunity',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Your subscription request is awaiting Admin approval.')
            ->assertSee('Pending')
            ->assertSee('Starter')
            ->assertDontSee($post->title);
    }

    public function test_expired_users_see_the_expired_message_and_no_feed(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->expired()->create([
            'package_id' => $this->package('starter')->id,
        ]);
        $post = $this->createPost(Subreddit::factory()->create(), 'expired-feed', [
            'title' => 'Hidden expired opportunity',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Your subscription has expired. Please contact the administrator to renew your access.')
            ->assertSee('Expired')
            ->assertSee('Starter')
            ->assertDontSee($post->title);
    }

    public function test_active_users_see_plan_details_and_opportunity_feed(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-01-01 10:00:00'));

        $user = User::factory()->create(['name' => 'Active Dashboard Member']);
        $this->activeSubscription($user, 'starter', 10);
        $post = $this->createPost(Subreddit::factory()->create(['name' => 'SaaS']), 'feed-one', [
            'title' => 'Validated onboarding opportunity',
            'selftext' => 'Founders struggle to activate new customers after signup.',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Product opportunities')
            ->assertSee('Welcome back, Active Dashboard Member')
            ->assertSee('Starter')
            ->assertSee('Active')
            ->assertSee('10 days remaining')
            ->assertSee($post->title)
            ->assertSee(route('member.opportunities.show', $post), false)
            ->assertSee('member-sidebar')
            ->assertSee('Billing')
            ->assertSee('href="'.route('dashboard').'" class="btn site-dashboard-btn"', false)
            ->assertSee('Logout')
            ->assertDontSee('Sign out')
            ->assertDontSee('href="'.route('account.show').'" class="btn btn-link site-login-link"', false);

        $this->travelBack();
    }

    public function test_member_header_shows_dashboard_and_logout_buttons(): void
    {
        $user = User::factory()->create();
        $this->activeSubscription($user);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('dashboard').'" class="btn site-dashboard-btn"', false)
            ->assertSee('Logout')
            ->assertDontSee('Sign out')
            ->assertDontSee('href="'.route('register').'" class="btn btn-primary site-cta-sm"', false);
    }

    public function test_guest_header_shows_login_without_signup_links_dashboard_or_logout(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('href="'.route('register', ['tab' => 'login']).'" class="btn btn-link site-login-link">Login</a>', false)
            ->assertDontSee('Get Started')
            ->assertDontSee('Create account')
            ->assertDontSee('href="'.route('register').'" class="btn btn-primary site-cta-sm"', false)
            ->assertDontSee('site-dashboard-btn', false)
            ->assertDontSee('Logout');
    }

    public function test_lifetime_users_see_the_same_feed_and_lifetime_access(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->lifetime()->create([
            'package_id' => $this->package('lifetime')->id,
        ]);
        $post = $this->createPost(Subreddit::factory()->create(), 'lifetime-feed', [
            'title' => 'Lifetime member opportunity',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Lifetime')
            ->assertSee('Lifetime access')
            ->assertSee($post->title)
            ->assertSee('member-sidebar')
            ->assertDontSee('days remaining');
    }

    public function test_starter_and_lifetime_subscribers_receive_the_same_dashboard_feed(): void
    {
        $starterUser = User::factory()->create();
        $lifetimeUser = User::factory()->create();

        $this->activeSubscription($starterUser);
        Subscription::factory()->for($lifetimeUser)->lifetime()->create([
            'package_id' => $this->package('lifetime')->id,
        ]);

        $post = $this->createPost(Subreddit::factory()->create(), 'shared-feed', [
            'title' => 'Shared opportunity for every active plan',
        ]);

        foreach ([$starterUser, $lifetimeUser] as $user) {
            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('Product opportunities')
                ->assertSee($post->title)
                ->assertSee('member-sidebar');
        }
    }

    public function test_upcoming_users_see_the_scheduled_message_without_feed_access(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->create([
            'package_id' => $this->package('starter')->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->addDays(2),
            'expires_at' => now()->addDays(32),
            'activated_at' => now(),
        ]);
        $post = $this->createPost(Subreddit::factory()->create(), 'upcoming-feed', [
            'title' => 'Hidden upcoming opportunity',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Your subscription starts on')
            ->assertSee('View account status')
            ->assertDontSee($post->title);
    }

    public function test_users_only_see_their_own_account_and_subscription_data(): void
    {
        $user = User::factory()->create([
            'name' => 'First Member',
            'email' => 'first@example.com',
        ]);
        $other = User::factory()->create([
            'name' => 'Second Member',
            'email' => 'second@example.com',
        ]);

        $this->activeSubscription($user);
        Subscription::factory()->for($other)->lifetime()->create([
            'package_id' => $this->package('lifetime')->id,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('First Member')
            ->assertSee('Starter')
            ->assertDontSee('Second Member')
            ->assertDontSee('second@example.com');
    }

    public function test_active_users_can_open_an_opportunity_detail_page(): void
    {
        $user = User::factory()->create();
        $this->activeSubscription($user);

        $post = $this->createPost(Subreddit::factory()->create(['name' => 'SaaS']), 'detail-one', [
            'title' => 'Detailed onboarding opportunity',
            'selftext' => 'This is the full community discussion for the opportunity.',
        ]);
        $analysis = $this->createCompletedAnalysis($post);
        BusinessIdea::query()->create([
            'ai_analysis_id' => $analysis->id,
            'source_post_id' => $post->id,
            'title' => 'Guided onboarding assistant',
            'description' => 'A product that guides new users through activation.',
            'product_type' => 'SaaS',
            'target_market' => 'B2B SaaS founders',
            'proposed_solution' => 'An onboarding checklist with activation analytics.',
            'mvp_features' => ['Checklist builder', 'Activation analytics'],
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->get(route('member.opportunities.show', $post))
            ->assertOk()
            ->assertSee('Opportunity details')
            ->assertSee($post->title)
            ->assertSee('Community discussion')
            ->assertSee('This is the full community discussion for the opportunity.')
            ->assertSee('Guided onboarding assistant')
            ->assertSee('B2B SaaS founders')
            ->assertSee('member-sidebar');
    }

    public function test_pending_and_expired_users_cannot_open_opportunity_details(): void
    {
        $subreddit = Subreddit::factory()->create();
        $post = $this->createPost($subreddit, 'gated-detail');

        $pendingUser = User::factory()->create();
        Subscription::factory()->for($pendingUser)->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->actingAs($pendingUser)
            ->get(route('member.opportunities.show', $post))
            ->assertRedirect(route('account.show'));

        $expiredUser = User::factory()->create();
        Subscription::factory()->for($expiredUser)->expired()->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->actingAs($expiredUser)
            ->get(route('member.opportunities.show', $post))
            ->assertRedirect(route('account.show'));

        Auth::logout();

        $this->get(route('member.opportunities.show', $post))->assertRedirect(route('login'));
    }

    public function test_active_users_cannot_open_a_non_qualified_post_detail(): void
    {
        $user = User::factory()->create();
        $this->activeSubscription($user);

        $post = $this->createPost(Subreddit::factory()->create(), 'not-qualified', [
            'qualification_status' => PostQualificationStatus::Pending,
        ]);

        $this->actingAs($user)
            ->get(route('member.opportunities.show', $post))
            ->assertNotFound();
    }

    public function test_members_can_view_billing_and_transaction_history(): void
    {
        $user = User::factory()->create([
            'name' => 'Billing Member',
            'email' => 'billing@example.com',
        ]);
        $this->activeSubscription($user);

        $this->actingAs($user)
            ->get(route('billing'))
            ->assertOk()
            ->assertSee('Billing')
            ->assertSee('Review your subscription and payment details')
            ->assertSee('Starter')
            ->assertSee('$29')
            ->assertSee('Active')
            ->assertSee('Activation date')
            ->assertSee('Expiration date')
            ->assertDontSee('no payment gateway is connected')
            ->assertSee('Activated by an administrator')
            ->assertSee('Transaction history')
            ->assertSee('Billing information')
            ->assertSee('Billing email')
            ->assertSee('billing@example.com')
            ->assertSee('Billing Member')
            ->assertSee('member-sidebar');
    }

    public function test_lifetime_members_see_no_expiration_on_billing(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->lifetime()->create([
            'package_id' => $this->package('lifetime')->id,
        ]);

        $this->actingAs($user)
            ->get(route('billing'))
            ->assertOk()
            ->assertSee('Lifetime — no expiry')
            ->assertSee('Lifetime access')
            ->assertDontSee('days remaining');
    }

    public function test_members_without_a_plan_see_billing_onboarding(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('billing'))
            ->assertOk()
            ->assertSee('No plan selected')
            ->assertSee('Choose a subscription')
            ->assertSee('member-sidebar');
    }

    public function test_administrator_usertype_keeps_admin_dashboard_access_without_a_subscription(): void
    {
        $admin = User::factory()->create(['usertype' => 'Administrator']);
        $this->assignSuperAdministratorRole($admin);

        $this->assertFalse((bool) $admin->is_admin);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Application overview');
    }

    private function activeSubscription(User $user, string $slug = 'starter', int $days = 30): Subscription
    {
        return Subscription::factory()->for($user)->create([
            'package_id' => $this->package($slug)->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays($days),
            'activated_at' => now(),
        ]);
    }

    private function createCompletedAnalysis(RedditPost $post): AiAnalysis
    {
        return AiAnalysis::query()->create([
            'post_id' => $post->id,
            'provider' => 'deepseek',
            'model' => 'deepseek-chat',
            'analysis_type' => 'business_opportunity',
            'analysis_result' => ['business_opportunity' => 'Guided onboarding assistant'],
            'analysis_status' => 'completed',
            'version' => 1,
            'analyzed_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createPost(Subreddit $subreddit, string $redditId, array $overrides = []): RedditPost
    {
        return RedditPost::query()->create(array_merge([
            'subreddit_id' => $subreddit->getKey(),
            'reddit_id' => $redditId,
            'title' => 'Opportunity '.$redditId,
            'selftext' => 'A real customer pain point from the community.',
            'author' => 'founder_'.$redditId,
            'score' => 10,
            'num_comments' => 4,
            'upvote_ratio' => 0.9,
            'permalink' => "/r/{$subreddit->name}/comments/{$redditId}/post/",
            'post_url' => "https://www.reddit.com/r/{$subreddit->name}/comments/{$redditId}/post/",
            'is_self' => true,
            'reddit_created_at' => now()->subDay(),
            'first_fetched_at' => now()->subDay(),
            'last_fetched_at' => now(),
            'qualification_status' => PostQualificationStatus::Qualified,
        ], $overrides));
    }

    private function package(string $slug): SubscriptionPackage
    {
        return SubscriptionPackage::query()->where('slug', $slug)->firstOrFail();
    }
}
