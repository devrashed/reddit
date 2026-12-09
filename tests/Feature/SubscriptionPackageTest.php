<?php

namespace Tests\Feature;

use App\Enums\SubscriptionBillingType;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionPackageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    public function test_default_packages_are_seeded_with_the_expected_values(): void
    {
        $starter = SubscriptionPackage::query()->where('slug', 'starter')->firstOrFail();
        $lifetime = SubscriptionPackage::query()->where('slug', 'lifetime')->firstOrFail();

        $this->assertSame('Starter', $starter->name);
        $this->assertEquals(29.00, (float) $starter->price);
        $this->assertSame(SubscriptionBillingType::Monthly, $starter->billing_type);
        $this->assertSame(30, $starter->duration_days);
        $this->assertTrue($starter->is_active);
        $this->assertCount(5, $starter->features);

        $this->assertSame('Lifetime', $lifetime->name);
        $this->assertEquals(99.00, (float) $lifetime->price);
        $this->assertSame(SubscriptionBillingType::OneTime, $lifetime->billing_type);
        $this->assertNull($lifetime->duration_days);
        $this->assertTrue($lifetime->isLifetime());
        $this->assertTrue($lifetime->is_active);
        $this->assertCount(5, $lifetime->features);
    }

    public function test_the_seeder_is_idempotent(): void
    {
        $this->seed(SubscriptionPackageSeeder::class);
        $this->seed(SubscriptionPackageSeeder::class);

        $this->assertSame(2, SubscriptionPackage::query()->count());
    }

    public function test_the_seeder_preserves_administrator_edited_packages(): void
    {
        $starter = SubscriptionPackage::query()->where('slug', 'starter')->firstOrFail();

        $starter->update([
            'name' => 'Custom Starter',
            'price' => 39.50,
            'description' => 'Custom package description.',
            'features' => ['Custom feature one', 'Custom feature two'],
            'is_active' => false,
            'sort_order' => 99,
            'badge' => 'Custom badge',
        ]);

        $this->seed(SubscriptionPackageSeeder::class);

        $starter->refresh();

        $this->assertSame('Custom Starter', $starter->name);
        $this->assertEquals(39.50, (float) $starter->price);
        $this->assertSame('Custom package description.', $starter->description);
        $this->assertSame(['Custom feature one', 'Custom feature two'], $starter->features);
        $this->assertFalse($starter->is_active);
        $this->assertSame(99, $starter->sort_order);
        $this->assertSame('Custom badge', $starter->badge);

        $this->assertSame(2, SubscriptionPackage::query()->count());
        $this->assertSame(
            'Lifetime',
            SubscriptionPackage::query()->where('slug', 'lifetime')->value('name')
        );
    }

    public function test_the_seeder_restores_a_missing_default_package_without_duplicates(): void
    {
        SubscriptionPackage::query()->where('slug', 'starter')->delete();

        $this->seed(SubscriptionPackageSeeder::class);

        $starter = SubscriptionPackage::query()->where('slug', 'starter')->firstOrFail();

        $this->assertEquals(29.00, (float) $starter->price);
        $this->assertSame(SubscriptionBillingType::Monthly, $starter->billing_type);
        $this->assertSame(30, $starter->duration_days);
        $this->assertSame(2, SubscriptionPackage::query()->count());

        $this->seed(SubscriptionPackageSeeder::class);

        $this->assertSame(2, SubscriptionPackage::query()->count());
    }

    public function test_the_active_scope_returns_only_active_packages_in_display_order(): void
    {
        SubscriptionPackage::factory()->inactive()->create([
            'name' => 'Hidden Package',
            'slug' => 'hidden-package',
            'sort_order' => 0,
        ]);

        SubscriptionPackage::factory()->create([
            'name' => 'Pro',
            'slug' => 'pro',
            'sort_order' => 3,
        ]);

        $slugs = SubscriptionPackage::query()->active()->pluck('slug')->all();

        $this->assertSame(['starter', 'lifetime', 'pro'], $slugs);
        $this->assertNotContains('hidden-package', $slugs);
    }

    public function test_prices_are_formatted_in_usd_with_cents_when_needed(): void
    {
        $whole = SubscriptionPackage::factory()->create(['price' => 29]);
        $cents = SubscriptionPackage::factory()->create(['price' => 149.50]);

        $this->assertSame('$29', $whole->formattedPrice());
        $this->assertSame('$149.50', $cents->formattedPrice());
    }

    public function test_monthly_and_lifetime_expiry_are_calculated_consistently(): void
    {
        $starter = SubscriptionPackage::query()->where('slug', 'starter')->firstOrFail();
        $lifetime = SubscriptionPackage::query()->where('slug', 'lifetime')->firstOrFail();

        $start = CarbonImmutable::parse('2026-01-01 10:00:00');

        $this->assertTrue($starter->expiresAtFrom($start)->equalTo($start->addDays(30)));
        $this->assertNull($lifetime->expiresAtFrom($start));
    }

    public function test_homepage_and_account_page_read_package_data_from_the_database(): void
    {
        SubscriptionPackage::query()->where('slug', 'starter')->update(['price' => 39.00]);
        SubscriptionPackage::query()->where('slug', 'lifetime')->update(['price' => 129.00]);

        $this->get('/')
            ->assertOk()
            ->assertSee('$39')
            ->assertSee('$129')
            ->assertDontSee('$29')
            ->assertDontSee('$99');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('$39')
            ->assertSee('$129')
            ->assertDontSee('$29')
            ->assertDontSee('$99');
    }

    public function test_new_active_packages_appear_without_code_changes(): void
    {
        SubscriptionPackage::factory()->create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 49.00,
            'billing_type' => SubscriptionBillingType::Monthly,
            'duration_days' => 30,
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Pro')
            ->assertSee('$49');
    }

    public function test_inactive_packages_are_not_displayed_to_visitors(): void
    {
        SubscriptionPackage::factory()->inactive()->create([
            'name' => 'Hidden Package',
            'slug' => 'hidden-package',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Hidden Package');
    }
}
