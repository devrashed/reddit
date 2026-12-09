<?php

namespace Tests\Feature\Admin;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class ReadPageWriteAuthorizationTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_view_only_subscription_pages_do_not_expire_subscriptions(): void
    {
        $viewer = $this->administratorWithPermissions(['subscriptions.view', 'users.view']);
        $subscription = $this->overdueSubscription();

        $this->actingAs($viewer)
            ->get(route('admin.subscriptions.index'))
            ->assertOk();

        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);

        $this->actingAs($viewer)
            ->get(route('admin.subscriptions.show', $subscription))
            ->assertOk();

        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);

        $this->actingAs($viewer)
            ->get(route('admin.users.index'))
            ->assertOk();

        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
    }

    public function test_subscription_expire_permission_still_allows_automatic_expiry_on_read_pages(): void
    {
        $expirer = $this->administratorWithPermissions([
            'subscriptions.view',
            'users.view',
            'subscriptions.expire',
        ]);
        $subscription = $this->overdueSubscription();

        $this->actingAs($expirer)
            ->get(route('admin.subscriptions.index'))
            ->assertOk();

        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
    }

    public function test_user_read_page_expiry_requires_the_subscription_expire_permission(): void
    {
        $expirer = $this->administratorWithPermissions([
            'users.view',
            'subscriptions.expire',
        ]);
        $subscription = $this->overdueSubscription();

        $this->actingAs($expirer)
            ->get(route('admin.users.index'))
            ->assertOk();

        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
    }

    private function overdueSubscription(): Subscription
    {
        $member = User::factory()->create();
        $package = SubscriptionPackage::factory()->create();

        return Subscription::factory()->for($member)->create([
            'package_id' => $package->getKey(),
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDays(40),
            'expires_at' => now()->subDay(),
            'activated_at' => now()->subDays(40),
        ]);
    }
}
