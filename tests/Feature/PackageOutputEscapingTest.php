<?php

namespace Tests\Feature;

use App\Enums\SubscriptionBillingType;
use App\Models\SubscriptionPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithAdmins;
use Tests\TestCase;

class PackageOutputEscapingTest extends TestCase
{
    use InteractsWithAdmins;
    use RefreshDatabase;

    public function test_package_fields_are_escaped_on_public_account_and_admin_package_pages(): void
    {
        $package = SubscriptionPackage::factory()->create([
            'name' => '<script>alert("name")</script>',
            'slug' => 'xss-package',
            'price' => 29,
            'billing_type' => SubscriptionBillingType::Monthly,
            'duration_days' => 30,
            'description' => '<b>unsafe description</b>',
            'features' => ['<img src=x onerror=alert(1)>'],
            'badge' => '<script>badge</script>',
            'is_active' => true,
        ]);

        $user = User::factory()->create();
        $admin = $this->adminUser();

        $escapedName = '&lt;script&gt;alert(&quot;name&quot;)&lt;/script&gt;';
        $escapedDescription = '&lt;b&gt;unsafe description&lt;/b&gt;';
        $escapedFeature = '&lt;img src=x onerror=alert(1)&gt;';
        $escapedBadge = '&lt;script&gt;badge&lt;/script&gt;';

        $this->get('/')
            ->assertOk()
            ->assertSee($escapedName, false)
            ->assertSee($escapedDescription, false)
            ->assertSee($escapedFeature, false)
            ->assertSee($escapedBadge, false)
            ->assertDontSee('<script>alert("name")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);

        $this->actingAs($user)
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee($escapedName, false)
            ->assertSee($escapedDescription, false)
            ->assertSee($escapedFeature, false)
            ->assertSee($escapedBadge, false)
            ->assertDontSee('<script>alert("name")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);

        $this->actingAs($admin)
            ->get(route('admin.packages.edit', $package))
            ->assertOk()
            ->assertSee($escapedName, false)
            ->assertSee($escapedDescription, false)
            ->assertSee($escapedFeature, false)
            ->assertSee($escapedBadge, false)
            ->assertDontSee('<script>alert("name")</script>', false)
            ->assertDontSee('<img src=x onerror=alert(1)>', false);
    }
}
