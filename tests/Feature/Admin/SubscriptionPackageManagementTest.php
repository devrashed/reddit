<?php

namespace Tests\Feature\Admin;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class SubscriptionPackageManagementTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_guests_cannot_access_package_management(): void
    {
        $this->get(route('admin.packages.index'))->assertRedirect(route('login'));
        $this->get(route('admin.packages.create'))->assertRedirect(route('login'));
    }

    public function test_members_cannot_access_package_management(): void
    {
        $member = User::factory()->create();
        $package = SubscriptionPackage::factory()->create();

        $this->actingAs($member)->get(route('admin.packages.index'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.packages.create'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.packages.edit', $package))->assertForbidden();
    }

    public function test_administrators_can_view_package_management(): void
    {
        $admin = $this->adminUser();
        $package = SubscriptionPackage::factory()->create([
            'name' => 'Admin Visible Plan',
            'slug' => 'admin-visible-plan',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('Subscription packages')
            ->assertSee('Admin Visible Plan')
            ->assertSee('Create package')
            ->assertSee(route('admin.packages.create'), false);

        $this->actingAs($admin)
            ->get(route('admin.packages.create'))
            ->assertOk()
            ->assertSee('Create subscription package');
    }

    public function test_administrators_can_view_the_package_edit_form(): void
    {
        $admin = $this->adminUser();
        $package = SubscriptionPackage::factory()->create([
            'name' => 'Editable Package',
            'slug' => 'editable-package',
            'features' => ['Editable feature'],
        ]);

        $this->actingAs($admin)
            ->get(route('admin.packages.edit', $package))
            ->assertOk()
            ->assertSee('Edit Editable Package')
            ->assertSee('editable-package')
            ->assertSee('Editable feature')
            ->assertSee('Save changes');
    }

    public function test_package_edit_form_explains_locked_billing_with_open_subscriptions(): void
    {
        $admin = $this->adminUser();
        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->create();
        Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
            'status' => SubscriptionStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.packages.edit', $package))
            ->assertOk()
            ->assertSee('Billing type and duration are locked');
    }

    public function test_administrators_can_create_a_monthly_package(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.packages.store'), $this->payload([
                'name' => 'Pro Monthly',
                'slug' => 'pro-monthly',
                'features' => ['First feature', 'Second feature'],
                'sort_order' => 4,
            ]))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success', 'Package created successfully.');

        $package = SubscriptionPackage::query()->where('slug', 'pro-monthly')->firstOrFail();

        $this->assertEquals(49.00, (float) $package->price);
        $this->assertSame('monthly', $package->billing_type->value);
        $this->assertSame(30, $package->duration_days);
        $this->assertSame(['First feature', 'Second feature'], $package->features);
        $this->assertTrue($package->is_active);
        $this->assertTrue($package->is_featured);
        $this->assertSame(4, $package->sort_order);
    }

    public function test_administrators_can_create_a_one_time_package_with_null_duration(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.packages.store'), $this->payload([
                'name' => 'Forever',
                'slug' => 'forever',
                'billing_type' => 'one_time',
                'duration_days' => 30,
            ]))
            ->assertRedirect(route('admin.packages.index'));

        $package = SubscriptionPackage::query()->where('slug', 'forever')->firstOrFail();

        $this->assertSame('one_time', $package->billing_type->value);
        $this->assertNull($package->duration_days);
    }

    public function test_monthly_packages_require_a_duration(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.packages.store'), $this->payload([
                'duration_days' => null,
            ]))
            ->assertSessionHasErrors('duration_days');

        $this->assertSame(0, SubscriptionPackage::query()->count());
    }

    public function test_duplicate_slugs_are_rejected(): void
    {
        SubscriptionPackage::factory()->create(['slug' => 'taken-slug']);

        $this->actingAs($this->adminUser())
            ->post(route('admin.packages.store'), $this->payload(['slug' => 'taken-slug']))
            ->assertSessionHasErrors('slug');
    }

    public function test_negative_prices_are_rejected(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.packages.store'), $this->payload(['price' => '-1']))
            ->assertSessionHasErrors('price');
    }

    public function test_invalid_billing_types_are_rejected(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.packages.store'), $this->payload(['billing_type' => 'yearly']))
            ->assertSessionHasErrors('billing_type');
    }

    public function test_features_are_saved_in_order_and_blank_or_duplicate_values_are_normalized(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.packages.store'), $this->payload([
                'name' => 'Feature Plan',
                'slug' => 'feature-plan',
                'features' => [' First ', '', 'Second', 'First', '   ', 'Third'],
            ]))
            ->assertRedirect(route('admin.packages.index'));

        $package = SubscriptionPackage::query()->where('slug', 'feature-plan')->firstOrFail();

        $this->assertSame(['First', 'Second', 'Third'], $package->features);
    }

    public function test_more_than_twenty_features_are_rejected(): void
    {
        $features = array_map(fn (int $index): string => 'Feature '.$index, range(1, 21));

        $this->actingAs($this->adminUser())
            ->post(route('admin.packages.store'), $this->payload(['features' => $features]))
            ->assertSessionHasErrors('features');
    }

    public function test_feature_length_is_validated(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.packages.store'), $this->payload([
                'features' => [str_repeat('a', 256)],
            ]))
            ->assertSessionHasErrors('features.0');
    }

    public function test_empty_feature_lists_are_allowed(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('admin.packages.store'), $this->payload([
                'name' => 'Empty Features',
                'slug' => 'empty-features',
                'features' => [],
            ]))
            ->assertRedirect(route('admin.packages.index'));

        $package = SubscriptionPackage::query()->where('slug', 'empty-features')->firstOrFail();

        $this->assertSame([], $package->features);
    }

    public function test_administrators_can_edit_package_fields_and_slug_stays_immutable(): void
    {
        $package = SubscriptionPackage::factory()->create([
            'name' => 'Old Name',
            'slug' => 'immutable-slug',
            'price' => 10,
            'description' => 'Old description',
            'features' => ['Old feature'],
        ]);

        $this->actingAs($this->adminUser())
            ->put(route('admin.packages.update', $package), $this->payload([
                'slug' => 'changed-slug',
                'name' => 'New Name',
                'price' => '59.00',
                'description' => 'New description',
                'badge' => 'Recommended',
                'is_featured' => '0',
                'sort_order' => 8,
                'features' => ['New feature one', 'New feature two'],
            ]))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success', 'Package updated successfully.');

        $package->refresh();

        $this->assertSame('immutable-slug', $package->slug);
        $this->assertSame('New Name', $package->name);
        $this->assertEquals(59.00, (float) $package->price);
        $this->assertSame('New description', $package->description);
        $this->assertSame('Recommended', $package->badge);
        $this->assertFalse($package->is_featured);
        $this->assertSame(8, $package->sort_order);
        $this->assertSame(['New feature one', 'New feature two'], $package->features);
    }

    public function test_existing_features_are_preserved_when_submitted_unchanged(): void
    {
        $package = SubscriptionPackage::factory()->create([
            'slug' => 'preserved-features',
            'features' => ['Keep one', 'Keep two'],
        ]);

        $this->actingAs($this->adminUser())
            ->put(route('admin.packages.update', $package), $this->payload([
                'slug' => 'ignored',
                'features' => ['Keep one', 'Keep two'],
            ]))
            ->assertRedirect(route('admin.packages.index'));

        $this->assertSame(['Keep one', 'Keep two'], $package->fresh()->features);
    }

    public function test_billing_type_and_duration_can_change_without_open_subscriptions(): void
    {
        $package = SubscriptionPackage::factory()->create([
            'slug' => 'billing-change',
            'billing_type' => 'monthly',
            'duration_days' => 30,
        ]);

        $this->actingAs($this->adminUser())
            ->put(route('admin.packages.update', $package), $this->payload([
                'billing_type' => 'one_time',
                'duration_days' => 30,
            ]))
            ->assertRedirect(route('admin.packages.index'));

        $package->refresh();

        $this->assertSame('one_time', $package->billing_type->value);
        $this->assertNull($package->duration_days);
    }

    public function test_unsafe_billing_type_change_is_blocked_with_open_subscriptions(): void
    {
        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->create([
            'billing_type' => 'monthly',
            'duration_days' => 30,
        ]);
        Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
            'status' => SubscriptionStatus::Pending,
        ]);

        $this->actingAs($this->adminUser())
            ->from(route('admin.packages.edit', $package))
            ->put(route('admin.packages.update', $package), $this->payload([
                'billing_type' => 'one_time',
            ]))
            ->assertRedirect(route('admin.packages.edit', $package))
            ->assertSessionHasErrors('billing_type');

        $this->assertSame('monthly', $package->fresh()->billing_type->value);
    }

    public function test_unsafe_duration_change_is_blocked_with_active_subscriptions(): void
    {
        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->create([
            'billing_type' => 'monthly',
            'duration_days' => 30,
        ]);
        Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $this->actingAs($this->adminUser())
            ->from(route('admin.packages.edit', $package))
            ->put(route('admin.packages.update', $package), $this->payload([
                'duration_days' => 60,
            ]))
            ->assertRedirect(route('admin.packages.edit', $package))
            ->assertSessionHasErrors('duration_days');

        $this->assertSame(30, $package->fresh()->duration_days);
    }

    public function test_price_changes_do_not_modify_existing_subscriptions(): void
    {
        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->create(['price' => 29]);
        $subscription = Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
            'admin_note' => 'Keep this record.',
        ]);

        $this->actingAs($this->adminUser())
            ->put(route('admin.packages.update', $package), $this->payload(['price' => '79.00']))
            ->assertRedirect(route('admin.packages.index'));

        $subscription->refresh();

        $this->assertEquals(79.00, (float) $package->fresh()->price);
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame('Keep this record.', $subscription->admin_note);
        $this->assertNull($subscription->package_snapshot);
    }

    public function test_administrators_can_deactivate_and_activate_packages_without_deleting_them(): void
    {
        $admin = $this->adminUser();
        $package = SubscriptionPackage::factory()->create(['is_active' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.packages.status', $package), ['is_active' => 0])
            ->assertSessionHas('success', 'Package deactivated successfully.');

        $this->assertFalse($package->fresh()->is_active);
        $this->assertDatabaseHas('subscription_packages', ['id' => $package->id]);

        $this->actingAs($admin)
            ->patch(route('admin.packages.status', $package), ['is_active' => 1])
            ->assertSessionHas('success', 'Package activated successfully.');

        $this->assertTrue($package->fresh()->is_active);
    }

    public function test_deactivation_does_not_modify_existing_subscriptions(): void
    {
        $user = User::factory()->create();
        $package = SubscriptionPackage::factory()->create(['is_active' => true]);
        $subscription = Subscription::factory()->for($user)->create([
            'package_id' => $package->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $this->actingAs($this->adminUser())
            ->patch(route('admin.packages.status', $package), ['is_active' => 0]);

        $subscription->refresh();

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertNotNull($subscription->expires_at);
    }

    public function test_members_cannot_change_package_status(): void
    {
        $member = User::factory()->create();
        $package = SubscriptionPackage::factory()->create(['is_active' => true]);

        $this->actingAs($member)
            ->patch(route('admin.packages.status', $package), ['is_active' => 0])
            ->assertForbidden();

        $this->assertTrue($package->fresh()->is_active);
    }

    public function test_package_hard_deletion_route_does_not_exist(): void
    {
        $this->assertFalse(Route::has('admin.packages.destroy'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Pro Plan',
            'slug' => 'pro-plan',
            'description' => 'A flexible package.',
            'price' => '49.00',
            'billing_type' => 'monthly',
            'duration_days' => 30,
            'features' => ['Feature one', 'Feature two'],
            'is_featured' => '1',
            'badge' => 'Recommended',
            'sort_order' => 3,
            'is_active' => '1',
        ], $overrides);
    }
}
