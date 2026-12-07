<?php

namespace Tests\Feature;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Database\Seeders\SubscriptionPackageSeeder;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPackageSeeder::class);
    }

    public function test_the_web_middleware_group_contains_csrf_protection(): void
    {
        $groups = app(Kernel::class)->getMiddlewareGroups();

        $this->assertContains(ValidateCsrfToken::class, $groups['web']);
    }

    public function test_authentication_and_subscription_forms_include_csrf_tokens(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="_token"', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="_token"', false);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('name="_token"', false);

        $pending = Subscription::factory()->create([
            'package_id' => $this->package('starter')->id,
        ]);

        $this->actingAs($this->adminUser())
            ->get(route('admin.subscriptions.show', $pending))
            ->assertOk()
            ->assertSee('name="_token"', false);
    }

    public function test_logout_still_signs_the_user_out_with_a_stale_csrf_token(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->app['env'] = 'local';

        $this->post('/logout')
            ->assertRedirect(route('register', ['tab' => 'login']))
            ->assertSessionHas('success');

        $this->app['env'] = 'testing';

        $this->assertGuest();
    }

    public function test_invalid_subscription_package_ids_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('account.show'))
            ->post(route('account.subscription.store'), ['package_id' => 999999])
            ->assertSessionHasErrors('package_id');

        $this->assertSame(0, Subscription::query()->count());
    }

    public function test_users_cannot_access_another_users_subscription_data(): void
    {
        $first = User::factory()->create([
            'name' => 'First Account',
            'email' => 'first-account@example.com',
        ]);
        $second = User::factory()->create([
            'name' => 'Second Account',
            'email' => 'second-account@example.com',
        ]);

        Subscription::factory()->for($first)->create([
            'package_id' => $this->package('starter')->id,
            'status' => SubscriptionStatus::Active,
            'starts_at' => now(),
            'expires_at' => now()->addDays(30),
            'activated_at' => now(),
        ]);
        Subscription::factory()->for($second)->lifetime()->create([
            'package_id' => $this->package('lifetime')->id,
        ]);

        $this->actingAs($first)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('first-account@example.com')
            ->assertSee('Starter')
            ->assertDontSee('Second Account')
            ->assertDontSee('second-account@example.com');

        $this->actingAs($first)
            ->get(route('member.workspace'))
            ->assertOk()
            ->assertSee('Starter')
            ->assertDontSee('Second Account')
            ->assertDontSee('second-account@example.com');
    }

    public function test_admin_subscription_filters_reject_invalid_status_values(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('admin.subscriptions.index', ['status' => 'not-a-status']))
            ->assertSessionHasErrors('status');
    }

    private function package(string $slug): SubscriptionPackage
    {
        return SubscriptionPackage::query()->where('slug', $slug)->firstOrFail();
    }
}
