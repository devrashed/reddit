<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class SubscriptionLifecycleEndToEndTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_admin_created_monthly_package_runs_through_selection_activation_history_and_deactivation(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.packages.store'), $this->packagePayload([
                'name' => 'QA Monthly Plan',
                'slug' => 'qa-monthly-plan',
                'price' => '149.00',
                'billing_type' => 'monthly',
                'duration_days' => 30,
                'features' => ['QA feature one', 'QA feature two'],
                'badge' => 'Popular',
                'sort_order' => 1,
            ]))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success');

        $package = SubscriptionPackage::query()->where('slug', 'qa-monthly-plan')->firstOrFail();

        $this->get('/')
            ->assertOk()
            ->assertSee('QA Monthly Plan')
            ->assertSee('$149')
            ->assertSee('QA feature one')
            ->assertSee('Choose QA Monthly Plan');

        $member = User::factory()->create();

        $this->actingAs($member)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('QA Monthly Plan')
            ->assertSee('QA feature one')
            ->assertSee('name="package_id" value="'.$package->id.'"', false);

        $this->actingAs($member)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => $package->id])
            ->assertRedirect(route('account.show'))
            ->assertSessionHas('success');

        $subscription = Subscription::query()->where('user_id', $member->id)->firstOrFail();

        $this->assertSame(SubscriptionStatus::Pending, $subscription->status);
        $this->assertNull($subscription->package_snapshot);

        $this->actingAs($admin)
            ->post(route('admin.subscriptions.activate', $subscription), [
                'payment_confirmed' => '1',
            ])
            ->assertRedirect(route('admin.subscriptions.show', $subscription))
            ->assertSessionHas('success');

        $subscription->refresh();
        $originalSnapshot = $subscription->package_snapshot;

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame('QA Monthly Plan', $originalSnapshot['package_name']);
        $this->assertSame('149.00', $originalSnapshot['price']);
        $this->assertSame(30, $originalSnapshot['duration_days']);
        $this->assertSame(['QA feature one', 'QA feature two'], $originalSnapshot['features']);
        $this->assertNotNull($subscription->expires_at);

        $this->actingAs($admin)
            ->put(route('admin.packages.update', $package), $this->packagePayload([
                'name' => 'QA Monthly Renamed',
                'slug' => 'qa-monthly-plan',
                'price' => '159.00',
                'billing_type' => 'monthly',
                'duration_days' => 30,
                'description' => 'Updated description',
                'features' => ['Updated feature'],
                'badge' => 'Updated badge',
                'sort_order' => 1,
            ]))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('success');

        $package->refresh();

        $this->assertSame('QA Monthly Renamed', $package->name);
        $this->assertEquals(159.00, (float) $package->price);

        $this->get('/')
            ->assertOk()
            ->assertSee('QA Monthly Renamed')
            ->assertSee('$159')
            ->assertSee('Updated feature');

        $this->actingAs($member)
            ->get(route('billing'))
            ->assertOk()
            ->assertSee('QA Monthly Plan')
            ->assertSee('$149')
            ->assertDontSee('QA Monthly Renamed')
            ->assertDontSee('$159');

        $this->actingAs($member)
            ->get(route('member.workspace'))
            ->assertOk()
            ->assertSee('QA Monthly Plan')
            ->assertSee('QA feature one')
            ->assertDontSee('QA Monthly Renamed')
            ->assertDontSee('Updated feature');

        $snapshotBeforeRenewal = $subscription->package_snapshot;
        $expiresBeforeRenewal = $subscription->expires_at;

        $this->actingAs($admin)
            ->post(route('admin.subscriptions.renew', $subscription), [
                'payment_confirmed' => '1',
            ])
            ->assertRedirect(route('admin.subscriptions.show', $subscription));

        $subscription->refresh();

        $this->assertSame($snapshotBeforeRenewal, $subscription->package_snapshot);
        $this->assertTrue($subscription->expires_at->greaterThan($expiresBeforeRenewal));

        $this->actingAs($admin)
            ->patch(route('admin.packages.status', $package), ['is_active' => 0])
            ->assertSessionHas('success');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('QA Monthly Renamed');

        $this->actingAs($member)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => $package->id])
            ->assertRedirect(route('account.show'))
            ->assertSessionHasErrors('package_id');

        $this->actingAs($member)
            ->get(route('member.workspace'))
            ->assertOk()
            ->assertSee('QA Monthly Plan');

        $this->actingAs($member)
            ->get(route('billing'))
            ->assertOk()
            ->assertSee('QA Monthly Plan')
            ->assertSee('$149');
    }

    public function test_admin_created_lifetime_package_activation_keeps_null_expiry(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('admin.packages.store'), $this->packagePayload([
                'name' => 'QA Lifetime Plan',
                'slug' => 'qa-lifetime-plan',
                'price' => '99.00',
                'billing_type' => 'one_time',
                'duration_days' => null,
                'features' => ['Lifetime feature'],
                'badge' => 'Best value',
                'is_featured' => '1',
                'sort_order' => 2,
            ]))
            ->assertRedirect(route('admin.packages.index'));

        $package = SubscriptionPackage::query()->where('slug', 'qa-lifetime-plan')->firstOrFail();

        $this->get('/')
            ->assertOk()
            ->assertSee('QA Lifetime Plan')
            ->assertSee('$99')
            ->assertSee('Lifetime feature');

        $member = User::factory()->create();

        $this->actingAs($member)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => $package->id])
            ->assertRedirect(route('account.show'));

        $subscription = Subscription::query()->where('user_id', $member->id)->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.subscriptions.activate', $subscription), [
                'payment_confirmed' => '1',
            ])
            ->assertRedirect(route('admin.subscriptions.show', $subscription));

        $subscription->refresh();

        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertNull($subscription->expires_at);
        $this->assertNull($subscription->package_snapshot['duration_days']);
        $this->assertSame('one_time', $subscription->package_snapshot['billing_type']);

        $this->actingAs($member)
            ->get(route('member.workspace'))
            ->assertOk()
            ->assertSee('QA Lifetime Plan')
            ->assertSee('Lifetime — no expiry');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function packagePayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'QA Package',
            'slug' => 'qa-package',
            'description' => 'QA package description',
            'price' => '49.00',
            'billing_type' => 'monthly',
            'duration_days' => 30,
            'features' => ['QA feature'],
            'is_featured' => '0',
            'badge' => null,
            'sort_order' => 0,
            'is_active' => '1',
        ], $overrides);
    }
}
