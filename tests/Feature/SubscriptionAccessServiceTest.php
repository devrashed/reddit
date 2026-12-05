<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionAccessService;
use Carbon\CarbonImmutable;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionAccessServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    public function test_it_grants_access_and_remaining_days_for_an_active_subscription(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-03-01 12:00:00'));

        $user = User::factory()->create();
        Subscription::factory()->for($user)->create([
            'package_id' => $this->package('starter')->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays(12),
            'activated_at' => now(),
        ]);

        $access = app(SubscriptionAccessService::class)->for($user);

        $this->assertTrue($access->hasAccess);
        $this->assertTrue($access->isActive());
        $this->assertSame(12, $access->remainingDays);
        $this->assertFalse($access->canRequestNew);
        $this->assertNull($access->message);
        $this->assertSame('Starter', $access->package?->name);

        $this->travelBack();
    }

    public function test_it_reports_pending_with_the_required_message(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $access = app(SubscriptionAccessService::class)->for($user);

        $this->assertFalse($access->hasAccess);
        $this->assertTrue($access->isPending());
        $this->assertFalse($access->canRequestNew);
        $this->assertSame('Your subscription request is awaiting Admin approval.', $access->message);
    }

    public function test_it_reports_expiry_and_allows_a_new_request(): void
    {
        $user = User::factory()->create();
        Subscription::factory()->for($user)->expired()->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $access = app(SubscriptionAccessService::class)->for($user);

        $this->assertFalse($access->hasAccess);
        $this->assertTrue($access->isExpired());
        $this->assertTrue($access->canRequestNew);
        $this->assertSame(
            'Your subscription has expired. Please contact the administrator to renew your access.',
            $access->message
        );
    }

    public function test_it_reports_lifetime_and_upcoming_access_without_current_access(): void
    {
        $lifetimeUser = User::factory()->create();
        Subscription::factory()->for($lifetimeUser)->lifetime()->create([
            'package_id' => $this->package('lifetime')->id,
        ]);

        $lifetime = app(SubscriptionAccessService::class)->for($lifetimeUser);

        $this->assertTrue($lifetime->hasAccess);
        $this->assertNull($lifetime->remainingDays);
        $this->assertNull($lifetime->display?->expires_at);

        $upcomingUser = User::factory()->create();
        Subscription::factory()->for($upcomingUser)->create([
            'package_id' => $this->package('starter')->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now()->addDays(3),
            'expires_at' => now()->addDays(33),
            'activated_at' => now(),
        ]);

        $upcoming = app(SubscriptionAccessService::class)->for($upcomingUser);

        $this->assertFalse($upcoming->hasAccess);
        $this->assertTrue($upcoming->isActive());
        $this->assertFalse($upcoming->canRequestNew);
        $this->assertSame(3, $upcoming->startsInDays);
        $this->assertStringContainsString('Your subscription starts on', (string) $upcoming->message);
    }

    private function package(string $slug): SubscriptionPackage
    {
        return SubscriptionPackage::query()->where('slug', $slug)->firstOrFail();
    }
}
