<?php

namespace Tests\Feature;

use App\Enums\SubscriptionBillingType;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class SubscriptionSnapshotTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_the_package_snapshot_column_exists_as_a_nullable_json_column(): void
    {
        $this->assertTrue(Schema::hasColumn('subscriptions', 'package_snapshot'));
    }

    public function test_package_snapshot_is_cast_to_an_array(): void
    {
        $snapshot = [
            'package_name' => 'Starter',
            'package_slug' => 'starter',
            'price' => '29.00',
            'currency' => 'USD',
            'billing_type' => 'monthly',
            'duration_days' => 30,
            'features' => [
                'Access to the platform',
                'Community Opportunity Discovery',
                'AI Pain Point Analysis',
                'Business Opportunity Reports',
                'Standard Dashboard Access',
            ],
        ];

        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->create();
        $subscription = Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
        ]);

        $subscription->forceFill(['package_snapshot' => $snapshot])->save();
        $subscription->refresh();

        $this->assertIsArray($subscription->package_snapshot);
        $this->assertSame($snapshot, $subscription->package_snapshot);
    }

    public function test_a_null_package_snapshot_remains_valid(): void
    {
        $subscription = Subscription::factory()->create();

        $this->assertNull($subscription->fresh()->package_snapshot);
    }

    public function test_existing_subscription_data_survives_the_snapshot_migration(): void
    {
        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->create();
        $subscription = Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
            'activated_at' => now(),
            'admin_note' => 'Preserve this note.',
        ]);

        $migration = require database_path('migrations/2026_12_08_000000_add_package_snapshot_to_subscriptions_table.php');

        $migration->down();

        $this->assertFalse(Schema::hasColumn('subscriptions', 'package_snapshot'));

        $migration->up();

        $this->assertTrue(Schema::hasColumn('subscriptions', 'package_snapshot'));

        $restored = Subscription::query()->findOrFail($subscription->getKey());

        $this->assertSame(SubscriptionStatus::Active, $restored->status);
        $this->assertSame('Preserve this note.', $restored->admin_note);
        $this->assertNotNull($restored->starts_at);
        $this->assertNotNull($restored->expires_at);
        $this->assertNull($restored->package_snapshot);
    }

    public function test_activation_captures_a_monthly_package_snapshot(): void
    {
        $package = $this->makePackage();
        $user = User::factory()->create();
        $subscription = $this->pendingFor($user, $package);

        $this->activateAs($this->adminUser(), $subscription);

        $subscription->refresh();

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertTrue($subscription->hasPackageSnapshot());
        $this->assertSame([
            'package_name' => 'Snapshot Starter',
            'package_slug' => 'snapshot-starter',
            'price' => '29.00',
            'currency' => 'USD',
            'billing_type' => 'monthly',
            'duration_days' => 30,
            'features' => ['First feature', 'Second feature', 'Third feature'],
        ], $subscription->package_snapshot);
        $this->assertSame('Snapshot Starter', $subscription->historicalPackageName());
        $this->assertSame('$29', $subscription->historicalPriceLabel());
        $this->assertSame('Monthly', $subscription->historicalBillingLabel());
        $this->assertSame('30 days', $subscription->historicalDurationLabel());
        $this->assertSame(['First feature', 'Second feature', 'Third feature'], $subscription->historicalFeatures());
        $this->assertFalse($subscription->historicalIsLifetime());
    }

    public function test_activation_captures_a_one_time_snapshot_with_null_duration(): void
    {
        $package = $this->makePackage([
            'name' => 'Snapshot Lifetime',
            'slug' => 'snapshot-lifetime',
            'price' => 99,
            'billing_type' => SubscriptionBillingType::OneTime,
            'duration_days' => null,
            'features' => ['Lifetime feature'],
        ]);
        $subscription = $this->pendingFor(User::factory()->create(), $package);

        $this->activateAs($this->adminUser(), $subscription);

        $subscription->refresh();

        $this->assertSame('Snapshot Lifetime', $subscription->package_snapshot['package_name']);
        $this->assertSame('99.00', $subscription->package_snapshot['price']);
        $this->assertSame('one_time', $subscription->package_snapshot['billing_type']);
        $this->assertNull($subscription->package_snapshot['duration_days']);
        $this->assertNull($subscription->expires_at);
        $this->assertTrue($subscription->historicalIsLifetime());
        $this->assertSame('Lifetime', $subscription->historicalDurationLabel());
        $this->assertSame('$99', $subscription->historicalPriceLabel());
        $this->assertSame('One-Time', $subscription->historicalBillingLabel());
    }

    public function test_snapshot_price_is_stored_with_two_decimal_places(): void
    {
        $package = $this->makePackage(['price' => 149.50]);
        $subscription = $this->pendingFor(User::factory()->create(), $package);

        $this->activateAs($this->adminUser(), $subscription);

        $subscription->refresh();

        $this->assertSame('149.50', $subscription->package_snapshot['price']);
        $this->assertSame('$149.50', $subscription->historicalPriceLabel());
    }

    public function test_snapshot_does_not_exist_before_admin_activation(): void
    {
        $package = $this->makePackage();
        $subscription = $this->pendingFor(User::factory()->create(), $package);

        $this->assertSame(SubscriptionStatus::Pending, $subscription->status);
        $this->assertNull($subscription->package_snapshot);
        $this->assertFalse($subscription->hasPackageSnapshot());
    }

    public function test_package_edits_do_not_change_an_existing_snapshot(): void
    {
        $package = $this->makePackage();
        $user = User::factory()->create();
        $subscription = $this->pendingFor($user, $package);

        $this->activateAs($this->adminUser(), $subscription);
        $subscription->refresh();
        $original = $subscription->package_snapshot;

        $package->update([
            'name' => 'Changed Name',
            'price' => 39,
            'description' => 'Changed description',
            'features' => ['Changed feature'],
            'badge' => 'Changed badge',
            'billing_type' => SubscriptionBillingType::OneTime,
            'duration_days' => null,
        ]);

        $subscription->refresh();

        $this->assertSame($original, $subscription->package_snapshot);
        $this->assertSame('Snapshot Starter', $subscription->historicalPackageName());
        $this->assertSame('$29', $subscription->historicalPriceLabel());
        $this->assertSame('Monthly', $subscription->historicalBillingLabel());
        $this->assertSame('30 days', $subscription->historicalDurationLabel());
        $this->assertSame(['First feature', 'Second feature', 'Third feature'], $subscription->historicalFeatures());
    }

    public function test_renewal_preserves_the_original_snapshot(): void
    {
        $admin = $this->adminUser();
        $package = $this->makePackage();
        $user = User::factory()->create();
        $subscription = $this->pendingFor($user, $package);

        $this->activateAs($admin, $subscription);
        $subscription->refresh();
        $original = $subscription->package_snapshot;
        $expiresBefore = $subscription->expires_at;

        $package->update([
            'name' => 'Renewed Name',
            'price' => 39,
            'features' => ['Renewed feature'],
        ]);

        $this->renewAs($admin, $subscription);

        $subscription->refresh();

        $this->assertSame($original, $subscription->package_snapshot);
        $this->assertSame('Snapshot Starter', $subscription->historicalPackageName());
        $this->assertSame('$29', $subscription->historicalPriceLabel());
        $this->assertTrue($subscription->expires_at->greaterThan($expiresBefore));
        $this->assertSame(1, Subscription::query()->where('user_id', $user->id)->count());
    }

    public function test_a_new_activation_after_package_changes_receives_a_new_snapshot(): void
    {
        $admin = $this->adminUser();
        $package = $this->makePackage();

        $first = $this->pendingFor(User::factory()->create(), $package);
        $this->activateAs($admin, $first);
        $first->refresh();
        $firstSnapshot = $first->package_snapshot;

        $package->update([
            'name' => 'Updated Plan',
            'price' => 39,
            'features' => ['Updated feature'],
        ]);

        $second = $this->pendingFor(User::factory()->create(), $package);
        $this->activateAs($admin, $second);
        $second->refresh();
        $first->refresh();

        $this->assertSame($firstSnapshot, $first->package_snapshot);
        $this->assertSame('Updated Plan', $second->package_snapshot['package_name']);
        $this->assertSame('39.00', $second->package_snapshot['price']);
        $this->assertSame(['Updated feature'], $second->package_snapshot['features']);
    }

    public function test_legacy_subscriptions_use_a_read_only_fallback_without_fabricating_a_snapshot(): void
    {
        $package = $this->makePackage();
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
            'activated_at' => now(),
            'package_snapshot' => null,
        ]);

        $this->assertFalse($subscription->hasPackageSnapshot());
        $this->assertNull($subscription->package_snapshot);
        $this->assertSame('Snapshot Starter', $subscription->historicalPackageName());
        $this->assertSame('$29', $subscription->historicalPriceLabel());
        $this->assertSame(['First feature', 'Second feature', 'Third feature'], $subscription->historicalFeatures());

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('member.workspace'))
            ->assertOk()
            ->assertSee('Snapshot Starter');

        $this->assertNull($subscription->fresh()->package_snapshot);
    }

    public function test_members_cannot_activate_subscriptions_or_capture_snapshots(): void
    {
        $member = User::factory()->create();
        $subscription = $this->pendingFor($member, $this->makePackage());

        $this->actingAs($member)
            ->post(route('admin.subscriptions.activate', $subscription), [
                'payment_confirmed' => '1',
            ])
            ->assertForbidden();

        $subscription->refresh();

        $this->assertSame(SubscriptionStatus::Pending, $subscription->status);
        $this->assertNull($subscription->package_snapshot);
    }

    public function test_frontend_snapshot_payloads_are_ignored_during_activation(): void
    {
        $subscription = $this->pendingFor(User::factory()->create(), $this->makePackage());

        $this->activateAs($this->adminUser(), $subscription, [
            'package_snapshot' => [
                'package_name' => 'Hacked Package',
                'package_slug' => 'hacked-package',
                'price' => '0.01',
                'currency' => 'USD',
                'billing_type' => 'monthly',
                'duration_days' => 30,
                'features' => ['Hacked feature'],
            ],
        ]);

        $subscription->refresh();

        $this->assertSame('Snapshot Starter', $subscription->package_snapshot['package_name']);
        $this->assertSame('29.00', $subscription->package_snapshot['price']);
        $this->assertSame(['First feature', 'Second feature', 'Third feature'], $subscription->package_snapshot['features']);
    }

    public function test_failed_activation_does_not_save_a_partial_snapshot(): void
    {
        $admin = $this->adminUser();
        $package = $this->makePackage();
        $user = User::factory()->create();

        $active = Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
            'activated_at' => now(),
        ]);
        $pending = $this->pendingFor($user, $package);

        $this->actingAs($admin)
            ->from(route('admin.subscriptions.show', $pending))
            ->post(route('admin.subscriptions.activate', $pending), [
                'payment_confirmed' => '1',
            ])
            ->assertSessionHasErrors('subscription');

        $pending->refresh();
        $active->refresh();

        $this->assertSame(SubscriptionStatus::Pending, $pending->status);
        $this->assertNull($pending->package_snapshot);
        $this->assertSame(SubscriptionStatus::Active, $active->status);
        $this->assertNull($active->package_snapshot);
    }

    public function test_billing_workspace_and_admin_review_use_historical_snapshot_values(): void
    {
        $admin = $this->adminUser();
        $package = $this->makePackage();
        $user = User::factory()->create();
        $subscription = $this->pendingFor($user, $package);

        $this->activateAs($admin, $subscription);

        $package->update([
            'name' => 'Changed Name',
            'price' => 39,
            'description' => 'Changed description',
            'features' => ['Changed feature'],
        ]);

        $this->actingAs($user)
            ->get(route('billing'))
            ->assertOk()
            ->assertSee('Snapshot Starter')
            ->assertSee('$29')
            ->assertDontSee('Changed Name')
            ->assertDontSee('$39');

        $this->actingAs($user)
            ->get(route('member.workspace'))
            ->assertOk()
            ->assertSee('Snapshot Starter')
            ->assertSee('First feature')
            ->assertDontSee('Changed feature')
            ->assertDontSee('Changed Name');

        $this->actingAs($admin)
            ->get(route('admin.subscriptions.show', $subscription))
            ->assertOk()
            ->assertSee('Package at activation')
            ->assertSee('Snapshot Starter')
            ->assertSee('Current package record')
            ->assertSee('Changed Name')
            ->assertSee('$39');
    }

    private function makePackage(array $overrides = []): SubscriptionPackage
    {
        return SubscriptionPackage::factory()->create(array_merge([
            'name' => 'Snapshot Starter',
            'slug' => 'snapshot-starter',
            'price' => 29,
            'billing_type' => SubscriptionBillingType::Monthly,
            'duration_days' => 30,
            'description' => 'Snapshot description',
            'features' => ['First feature', 'Second feature', 'Third feature'],
            'is_featured' => true,
            'badge' => 'Best value',
            'is_active' => true,
            'sort_order' => 1,
        ], $overrides));
    }

    private function pendingFor(User $user, SubscriptionPackage $package): Subscription
    {
        return Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
            'status' => SubscriptionStatus::Pending,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function activateAs(User $admin, Subscription $subscription, array $overrides = []): void
    {
        $this->actingAs($admin)
            ->post(route('admin.subscriptions.activate', $subscription), array_merge([
                'payment_confirmed' => '1',
            ], $overrides))
            ->assertRedirect(route('admin.subscriptions.show', $subscription))
            ->assertSessionHas('success');
    }

    private function renewAs(User $admin, Subscription $subscription): void
    {
        $this->actingAs($admin)
            ->post(route('admin.subscriptions.renew', $subscription), [
                'payment_confirmed' => '1',
            ])
            ->assertRedirect(route('admin.subscriptions.show', $subscription))
            ->assertSessionHas('success');
    }
}
