<?php

namespace Tests\Feature;

use App\Enums\SubscriptionBillingType;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPricingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    public function test_homepage_renders_active_packages_with_dynamic_fields_in_sort_order(): void
    {
        $growth = SubscriptionPackage::factory()->create([
            'name' => 'Growth Plan',
            'slug' => 'growth-plan',
            'price' => 149.50,
            'billing_type' => SubscriptionBillingType::Monthly,
            'duration_days' => 30,
            'description' => 'Dynamic growth package description.',
            'features' => ['Growth feature one', 'Growth feature two'],
            'is_featured' => true,
            'badge' => 'Popular',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Growth Plan', 'Starter', 'Lifetime'])
            ->assertSee('$149.50')
            ->assertSee('Dynamic growth package description.')
            ->assertSee('Growth feature one')
            ->assertSee('Growth feature two')
            ->assertSee('Popular')
            ->assertSee('Choose Growth Plan')
            ->assertSee('pricing-card featured', false);

        $this->assertTrue($growth->is_active);
    }

    public function test_inactive_packages_are_hidden_from_homepage_and_account_selection(): void
    {
        $hidden = SubscriptionPackage::factory()->inactive()->create([
            'name' => 'Hidden Plan',
            'slug' => 'hidden-plan',
        ]);

        $user = User::factory()->create();

        $this->get('/')
            ->assertOk()
            ->assertDontSee($hidden->name);

        $this->actingAs($user)
            ->get(route('account.show'))
            ->assertOk()
            ->assertDontSee($hidden->name);
    }

    public function test_empty_active_package_list_renders_clean_empty_states(): void
    {
        SubscriptionPackage::query()->update(['is_active' => false]);

        $user = User::factory()->create();

        $this->get('/')
            ->assertOk()
            ->assertSee('Subscription packages are being configured. Please check back shortly.')
            ->assertDontSee('Choose Starter');

        $this->actingAs($user)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('No subscription packages are available right now. Please check back shortly.')
            ->assertDontSee('name="package_id"', false);
    }

    public function test_single_active_package_is_displayed_without_extra_cards(): void
    {
        SubscriptionPackage::query()->where('slug', 'lifetime')->update(['is_active' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Starter')
            ->assertSee('$29')
            ->assertSee('Choose Starter')
            ->assertDontSee('$99');
    }

    public function test_multiple_active_packages_are_all_displayed(): void
    {
        SubscriptionPackage::factory()->create([
            'name' => 'Pro Plan',
            'slug' => 'pro-plan',
            'price' => 49,
            'is_active' => true,
            'sort_order' => 3,
            'features' => ['Pro feature'],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Starter')
            ->assertSee('Lifetime')
            ->assertSee('Pro Plan')
            ->assertSee('Pro feature');
    }

    public function test_guest_package_buttons_link_to_member_registration(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Choose Starter')
            ->assertSee('href="'.route('register', ['plan' => 'starter']).'"', false);
    }

    public function test_authenticated_member_package_buttons_link_to_account_plans(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('Choose Starter')
            ->assertSee('href="'.route('account.show').'#plans"', false);
    }

    public function test_account_selection_uses_the_same_active_package_data(): void
    {
        $growth = SubscriptionPackage::factory()->create([
            'name' => 'Growth Plan',
            'slug' => 'growth-plan',
            'price' => 149.50,
            'billing_type' => SubscriptionBillingType::Monthly,
            'duration_days' => 30,
            'description' => 'Account growth description.',
            'features' => ['Account feature one', 'Account feature two'],
            'is_featured' => true,
            'badge' => 'Popular',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSeeInOrder(['Growth Plan', 'Starter', 'Lifetime'])
            ->assertSee('$149.50')
            ->assertSee('Account growth description.')
            ->assertSee('Account feature one')
            ->assertSee('Account feature two')
            ->assertSee('Popular')
            ->assertSee(route('account.subscription.store'), false)
            ->assertSee('name="package_id" value="'.$growth->id.'"', false);
    }

    public function test_inactive_package_submission_is_rejected(): void
    {
        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->inactive()->create([
            'name' => 'Unavailable Plan',
            'slug' => 'unavailable-plan',
        ]);

        $this->actingAs($user)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => $package->id])
            ->assertRedirect(route('account.show'))
            ->assertSessionHasErrors('package_id');

        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_invalid_package_id_submission_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => 999999])
            ->assertRedirect(route('account.show'))
            ->assertSessionHasErrors('package_id');

        $this->assertSame(0, Subscription::query()->count());
    }
}
