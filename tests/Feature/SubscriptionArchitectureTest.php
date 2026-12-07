<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionService;
use Carbon\CarbonImmutable;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class SubscriptionArchitectureTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    public function test_subscription_relationships_are_wired(): void
    {
        $member = User::factory()->create();
        $admin = $this->adminUser();
        $package = $this->package('starter');

        $subscription = Subscription::factory()->for($member)->create([
            'package_id' => $package->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
            'activated_at' => now(),
            'activated_by' => $admin->id,
        ]);

        $this->assertTrue($subscription->user->is($member));
        $this->assertTrue($subscription->package->is($package));
        $this->assertTrue($subscription->activatedBy->is($admin));
        $this->assertTrue($member->subscriptions()->whereKey($subscription->id)->exists());
        $this->assertTrue($package->subscriptions()->whereKey($subscription->id)->exists());
        $this->assertTrue($member->fresh()->latestSubscription->is($subscription));
    }

    public function test_subscription_tables_have_expected_indexes_and_foreign_keys(): void
    {
        $indexes = collect(Schema::getIndexes('subscriptions'))->pluck('name');

        $this->assertTrue($indexes->contains('subscriptions_user_id_status_index'));
        $this->assertTrue($indexes->contains('subscriptions_status_expires_at_index'));

        $foreignTables = collect(Schema::getForeignKeys('subscriptions'))->pluck('foreign_table');

        $this->assertTrue($foreignTables->contains('users'));
        $this->assertTrue($foreignTables->contains('subscription_packages'));

        $packageIndexes = collect(Schema::getIndexes('subscription_packages'))->pluck('name');

        $this->assertTrue($packageIndexes->contains('subscription_packages_slug_unique'));
    }

    public function test_activation_and_expiration_logic_are_reusable_through_the_service(): void
    {
        $service = app(SubscriptionService::class);
        $admin = $this->adminUser();
        $member = User::factory()->create();
        $startsAt = CarbonImmutable::instance(now()->addDays(2)->startOfHour());

        $pending = Subscription::factory()->for($member)->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $active = $service->activate($pending, $admin, 'Architecture test', $startsAt);
        $expectedExpiry = $startsAt->addDays(30);

        $this->assertSame(SubscriptionStatus::Active, $active->status);
        $this->assertTrue($active->starts_at->equalTo($startsAt));
        $this->assertTrue($active->expires_at->equalTo($expectedExpiry));

        $active->forceFill([
            'status' => SubscriptionStatus::Active,
            'expires_at' => now()->subDay(),
        ])->save();

        $this->assertSame(1, $service->expireOverdueForUser($member));
        $this->assertSame(SubscriptionStatus::Expired, $active->fresh()->status);

        $otherMember = User::factory()->create();
        $other = Subscription::factory()->for($otherMember)->create([
            'package_id' => $this->package('starter')->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->subDays(31),
            'expires_at' => now()->subDay(),
            'activated_at' => now()->subDays(31),
        ]);

        $this->assertSame(1, $service->expireOverdue());
        $this->assertSame(SubscriptionStatus::Expired, $other->fresh()->status);
    }

    public function test_subscription_and_user_query_scopes_filter_records(): void
    {
        $pendingMember = User::factory()->create([
            'name' => 'Pending Person',
            'email' => 'pending@example.com',
        ]);
        $expiredMember = User::factory()->create([
            'name' => 'Expired Person',
            'email' => 'expired@example.com',
        ]);
        $this->adminUser();

        Subscription::factory()->for($pendingMember)->create([
            'package_id' => $this->package('starter')->id,
        ]);
        Subscription::factory()->for($expiredMember)->expired()->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->assertSame(1, Subscription::query()->withStatus('pending')->count());
        $this->assertSame(1, Subscription::query()->withStatus('expired')->count());
        $this->assertSame(2, Subscription::query()->withStatus(null)->count());
        $this->assertSame(1, Subscription::query()->searchUser('pending@example.com')->count());
        $this->assertSame(0, Subscription::query()->searchUser('missing@example.com')->count());

        $this->assertSame(1, User::query()->searchNameOrEmail('Pending Person')->count());
        $this->assertSame(1, User::query()->searchNameOrEmail('pending@example.com')->count());
        $this->assertSame(2, User::query()->role('member')->count());
        $this->assertSame(1, User::query()->role('admin')->count());
    }

    private function package(string $slug): SubscriptionPackage
    {
        return SubscriptionPackage::query()->where('slug', $slug)->firstOrFail();
    }
}
